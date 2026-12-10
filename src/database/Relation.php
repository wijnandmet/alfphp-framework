<?php

namespace ALF\Database;

class Relation implements \IteratorAggregate, \Countable
{
    public ?string $_name = null;

    public function __construct(
        protected Model $parent,
        protected string $type,
        protected string $class,
        protected ?string $column = null,
        protected ?string $through = null,
        protected ?string $secondColumn = null,
    ) {
    }

    public function get() {
        $name = $this->_name ?? $this->resolveName();
        if ($name !== null && array_key_exists($name, $this->parent->_relations)) {
            return $this->parent->_relations[$name];
        }

        return match ($this->type) {
            'hasOne' => $this->loadOne(),
            'hasMany' => $this->loadMany(),
            'hasManyThrough' => $this->loadManyThrough(),
            default => null,
        };
    }

    public function first() {
        $result = $this->get();
        if (is_array($result)) {
            return $result[0] ?? null;
        }
        return $result;
    }

    public function count(): int {
        $result = $this->get();
        if (is_array($result)) {
            return count($result);
        }
        return $result === null ? 0 : 1;
    }

    public function getIterator(): \Traversable {
        $result = $this->get();
        if ($result === null) {
            return new \ArrayIterator([]);
        }
        return new \ArrayIterator(is_array($result) ? $result : [$result]);
    }

    /**
     * Batch-load deze relatie voor een lijst parents (1 query i.p.v. N).
     */
    public function eager(array $parents): void {
        if ($this->_name === null || empty($parents)) {
            return;
        }

        match ($this->type) {
            'hasOne' => $this->eagerOne($parents),
            'hasMany' => $this->eagerMany($parents),
            'hasManyThrough' => $this->eagerThrough($parents),
        };
    }

    private function loadOne(): ?Model {
        $related = new $this->class;
        $fk = $this->column ?? $this->parent->singularize($related->table) . '_id';
        $id = $this->parent->{$fk} ?? null;

        if ($id === null) {
            return null;
        }

        return $this->class::model()->where('id', $id)->first();
    }

    private function loadMany(): array {
        $related = new $this->class;
        $fk = $this->column ?? $this->parent->singularize($this->parent->table) . '_id';

        return $this->class::model()
            ->where($fk, $this->parent->_data['id'] ?? 0)
            ->get();
    }

    private function loadManyThrough(): array {
        [$related, $pivot, $thisColumn, $relatedColumn] = $this->throughParts();

        $rows = $this->class::model()
            ->select([$related->table . '.*', $pivot->table . '.' . $thisColumn . ' AS _relation_fk'])
            ->join($pivot->table, $pivot->table . '.' . $relatedColumn, $related->table . '.id')
            ->where($pivot->table . '.' . $thisColumn, $this->parent->_data['id'] ?? 0)
            ->get();

        foreach ($rows as $row) {
            unset($row->_data['_relation_fk']);
        }

        return $rows;
    }

    private function eagerOne(array $parents): void {
        $related = new $this->class;
        $fk = $this->column ?? $this->parent->singularize($related->table) . '_id';

        $fkValues = [];
        foreach ($parents as $p) {
            $v = $p->{$fk} ?? null;
            if ($v !== null) {
                $fkValues[$v] = true;
            }
        }

        $map = [];
        if (!empty($fkValues)) {
            foreach ($this->class::model()->where('id', array_keys($fkValues), 'IN')->get() as $m) {
                $map[$m->_data['id']] = $m;
            }
        }

        foreach ($parents as $p) {
            $p->_relations[$this->_name] = $map[$p->{$fk} ?? ''] ?? null;
        }
    }

    private function eagerMany(array $parents): void {
        $related = new $this->class;
        $fk = $this->column ?? $this->parent->singularize($this->parent->table) . '_id';

        $ids = [];
        foreach ($parents as $p) {
            if (isset($p->_data['id'])) {
                $ids[] = $p->_data['id'];
            }
        }

        $grouped = array_fill_keys($ids, []);
        if (!empty($ids)) {
            foreach ($this->class::model()->where($fk, $ids, 'IN')->get() as $m) {
                $grouped[$m->_data[$fk]][] = $m;
            }
        }

        foreach ($parents as $p) {
            $p->_relations[$this->_name] = $grouped[$p->_data['id'] ?? ''] ?? [];
        }
    }

    private function eagerThrough(array $parents): void {
        [$related, $pivot, $thisColumn, $relatedColumn] = $this->throughParts();

        $ids = [];
        foreach ($parents as $p) {
            if (isset($p->_data['id'])) {
                $ids[] = $p->_data['id'];
            }
        }

        $grouped = array_fill_keys($ids, []);
        if (!empty($ids)) {
            $rows = $this->class::model()
                ->select([$related->table . '.*', $pivot->table . '.' . $thisColumn . ' AS _relation_fk'])
                ->join($pivot->table, $pivot->table . '.' . $relatedColumn, $related->table . '.id')
                ->where($pivot->table . '.' . $thisColumn, $ids, 'IN')
                ->get();

            foreach ($rows as $m) {
                $pfk = $m->_data['_relation_fk'] ?? null;
                unset($m->_data['_relation_fk']);
                if ($pfk !== null && isset($grouped[$pfk])) {
                    $grouped[$pfk][] = $m;
                }
            }
        }

        foreach ($parents as $p) {
            $p->_relations[$this->_name] = $grouped[$p->_data['id'] ?? ''] ?? [];
        }
    }

    /**
     * Zoekt de naam van deze relatie op het parent-model, zodat eager
     * geloadede data (_relations) ook via directe method-calls werkt.
     */
    private function resolveName(): ?string {
        foreach (get_class_methods($this->parent) as $method) {
            if (in_array($method, ['relation', 'hasOne', 'hasMany', 'hasManyThrough'], true)) {
                continue;
            }
            try {
                $candidate = $this->parent->relation($method);
            } catch (\Throwable) {
                continue;
            }
            if ($candidate !== null
                && $candidate->type === $this->type
                && $candidate->class === $this->class
                && $candidate->column === $this->column
                && $candidate->through === $this->through
                && $candidate->secondColumn === $this->secondColumn
            ) {
                return $this->_name = $method;
            }
        }
        return null;
    }

    private function throughParts(): array {
        $related = new $this->class;
        $pivot = new $this->through;
        $thisColumn = $this->column ?? $this->parent->singularize($this->parent->table) . '_id';
        $relatedColumn = $this->secondColumn ?? $this->parent->singularize($related->table) . '_id';

        return [$related, $pivot, $thisColumn, $relatedColumn];
    }
}
