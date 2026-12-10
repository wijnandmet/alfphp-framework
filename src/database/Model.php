<?php

namespace ALF\Database;


class Model
{
	use \ALF\Traits\Inflator;

    public string $table = '';

    public array $columns = [];

    public bool $timestamps = true;

    public bool $softDeletes = false;

	public array $_data = [];

	public array $_relations = [];

	public function __construct() {
		if ($this->table === '') {
			$table = $this->removeEndWord(get_class($this), 'Model');
			$table = $this->tableify($table);
			$table = $this->pluralize($table);
			$this->table = $table;
		}
	}

    public static function model() {
        return (new Query(static::class));
    }

    public function hasOne(string $class, ?string $columnname = null): Relation {
        return new Relation($this, 'hasOne', $class, $columnname);
    }

    public function hasMany(string $class, ?string $columnname = null): Relation {
        return new Relation($this, 'hasMany', $class, $columnname);
    }

    public function hasManyThrough(string $class, string $through, ?string $thisColumn = null, ?string $relatedColumn = null): Relation {
        return new Relation($this, 'hasManyThrough', $class, $thisColumn, $through, $relatedColumn);
    }

    /**
     * Benoemde relaties: methoden op het model die een Relation teruggeven.
     * Bijv. public function category() { return $this->hasOne(CategoryModel::class); }
     */
    public function relation(string $name): ?Relation {
        if (!method_exists($this, $name)) {
            return null;
        }
        try {
            $relation = $this->$name();
        } catch (\Throwable) {
            return null;
        }
        if (!$relation instanceof Relation) {
            return null;
        }
        $relation->_name = $name;
        return $relation;
    }

	public static function fill($data) {
		$model = new static;
		$model->_data = $data;
        return $model->save();
	}

	public function save($data = null) {
		return (new Query(static::class))
            ->save($this, $data ?? $this->_data);
	}

	public function delete() {
		return (new Query(static::class))
			->delete($this, (int) $this->_data['id']);
	}

    private function getTable() {
        return $this->table;
    }


	public function __get($name) {
		if (array_key_exists($name, $this->_data)) {
			return $this->_data[$name];
		}
		$relation = $this->relation($name);
		if ($relation !== null) {
			return $relation->get();
		}
		return $this->_data[$name] ?? null;
	}

	public function __isset($name) {
		return isset($this->_data[$name]) || $this->relation($name) !== null;
	}

	public function __set($key, $value) {
		$this->_data[$key] = $value;
	}

    public static function __callStatic($name, $arguments)
    {
        $instance = new static;
        if (method_exists($instance, $name)) {
            return $instance->$name(...$arguments);
        }

        throw new \Exception('Could not load ' . $name . ' of class ' . static::class . ' because it does not exist');
    }

    public function __call($name, $arguments)
    {
        if (method_exists($this, $name)) {
            return $this->$name(...$arguments);
        }

        $relation = $this->relation($name);
        if ($relation !== null) {
            return $relation;
        }

        throw new \Exception('Could not load ' . $name . ' of class ' . __CLASS__ . ' because it does not exist');
    }
}