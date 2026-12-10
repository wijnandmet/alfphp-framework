<?php

namespace ALF\Database;

class Query
{
	protected $_mdl = null;
	protected $table;

	protected array $_querybuilder = [
		'select' => '*',
		'where' => [],
		'joins' => [],
		'order' => [],
		'group' => [],
		'limit' => null
	];

	protected array $_with = [];

	public function __construct($mdl = null) {
		if ($mdl) {
			$this->_mdl = new $mdl;
		}
	}

	public function first() {
		$item = $this->limit(1)->get();
		return $item[0] ?? null;
	}

	public function last() {
		$item = $this->order('id DESC')->limit(1)->get();
		return $item[0] ?? null;
	}

	public function get() {
		$querybuilder = $this->_querybuilder;
		if ($this->_mdl !== null && $this->_mdl->softDeletes) {
			$querybuilder['where'][] = ['column' => 'deleted_at', 'value' => null, 'type' => 'IS NULL'];
		}
		$results = $this->_get_query($querybuilder);

		if ($this->_mdl !== null) {
			$list = [];
			if (!empty($results)) {
				foreach ($results AS $result) {
					$model = clone $this->_mdl;
					$model->_data = $result;
					$list[] = $model;
				}
			}
			\ALF\Debug::model(get_class($this->_mdl), count($list));
			$this->eagerLoad($list);
			return $list;
		}

		return $results;
    }

	public function with(array|string $relations) {
		$this->_with = array_merge($this->_with, (array) $relations);
		return $this;
	}

	private function eagerLoad(array $models): void {
		if (empty($this->_with) || empty($models)) {
			return;
		}
		foreach ($this->_with as $name) {
			$relation = $this->_mdl->relation($name);
			if ($relation !== null) {
				$relation->eager($models);
			}
		}
	}

	public function table(string $table) {
		$this->table = $table;
		return $this;
	}

	public function where($key, $value, $type = '=') {
		$this->_querybuilder['where'][] = ['column' => $key, 'value' => $value, 'type' => $type];
		return $this;
	}



	public function join(string $table, string $left, string $right, string $type = 'INNER') {
		$this->_querybuilder['joins'][] = [
			'type' => strtoupper($type),
			'table' => $table,
			'column-left' => $left,
			'column-right' => $right,
		];
		return $this;
	}

	public function select($keyValues) {
		$current = $this->_querybuilder['select'];
		if ($current === '*') {
			$current = [];
		}
		$this->_querybuilder['select'] = array_merge((array) $current, (array) $keyValues);
		return $this;
	}

	public function order(string $order) {
		$parts = preg_split('/\s+/', trim($order));
		$column = $parts[0] ?? '';
		$direction = strtoupper($parts[1] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
		$this->_querybuilder['order'][$column] = $direction;
		return $this;
	}

	public function group(mixed $group) {
		$this->_querybuilder['group'][] = $group;
		return $this;
	}

	public function limit(int $limit, int $offset = 0) {
		$this->_querybuilder['limit'] = $limit;
		$this->_querybuilder['offset'] = $offset;
		return $this;
	}

	public function count(): int {
		$qb = $this->_querybuilder;
		$qb['select'] = 'COUNT(*) AS c';
		$qb['limit'] = null;
		$qb['offset'] = null;
		$qb['order'] = [];
		if ($this->_mdl !== null && $this->_mdl->softDeletes) {
			$qb['where'][] = ['column' => 'deleted_at', 'value' => null, 'type' => 'IS NULL'];
		}
		$rows = $this->_get_query($qb);
		return (int) ($rows[0]['c'] ?? 0);
	}

	public function paginate(int $perPage = 15): Paginator {
		$params = \ALF\Request::get('params') ?? [];
		$page = max(1, (int) ($params['page'] ?? 1));
		$total = $this->count();
		$lastPage = max(1, (int) ceil($total / $perPage));
		$page = min($page, $lastPage);
		$items = $this->limit($perPage, ($page - 1) * $perPage)->get();
		return new Paginator($items, $total, $perPage, $page, $lastPage);
	}


    public function save(Model $model, array $data) {
        if ($model->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $id = $data['id'] ?? $model->_data['id'] ?? null;
            if (empty($id)) {
                $data['created_at'] = $data['updated_at'];
            }
        }
        $id = $data['id'] ?? $model->_data['id'] ?? null;
        if (!empty($id)) {
            return $this->update($model, $data, (int) $id);
        }
        return $this->insert($model, $data);
    }

    public function insert(Model $model, array $data) {
        $columns = array_keys($data);
        $placeholders = [];
        $params = [];

        foreach ($data as $i => $value) {
            $ph = 'p' . $i;
            $placeholders[] = ':' . $ph;
            $params[$ph] = $value;
        }

        $sql = 'INSERT INTO `' . $model->table . '` (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $placeholders) . ')';
        $this->execute($sql, $params);

        $id = (int) $this->execute('SELECT LAST_INSERT_ID()', null, 'get')->fetchColumn();
        $model->_data['id'] = $id;

        return $this->reload($model);
    }

    public function update(Model $model, array $data, int $id) {
        $sets = [];
        $params = ['id' => $id];

        foreach ($data as $column => $value) {
            if ($column === 'id') {
                continue;
            }
            $ph = 'p' . count($params);
            $sets[] = "`{$column}` = :{$ph}";
            $params[$ph] = $value;
        }

        if (!empty($sets)) {
            $sql = 'UPDATE `' . $model->table . '` SET ' . implode(', ', $sets) . ' WHERE `id` = :id';
            $this->execute($sql, $params);
        }

        $model->_data['id'] = $id;
        return $this->reload($model);
    }

    private function reload(Model $model) {
        $fresh = $this->where('id', $model->_data['id'] ?? null)->first();
        if ($fresh !== null) {
            $model->_data = $fresh->_data;
        }
        return $model;
    }

    public function delete(Model $model, int $id) {
        if ($model->softDeletes) {
            $this->execute('UPDATE `' . $model->table . '` SET `deleted_at` = :deleted_at WHERE `id` = :id', [
                'deleted_at' => date('Y-m-d H:i:s'),
                'id' => $id,
            ]);
            return true;
        }
        $this->execute('DELETE FROM `' . $model->table . '` WHERE `id` = :id', ['id' => $id]);
        return true;
    }

    private function _get_query(array $querybuilder) {
		$query = [];
		$params = [];

		// SELECT
		$select = $this->table . '.*';
		if (!empty($querybuilder['select'])) {
			$select = is_array($querybuilder['select'])
				? implode(', ', $querybuilder['select'])
				: $querybuilder['select'];
		}
		$query[] = "SELECT {$select}";

		// FROM
		if ($this->_mdl !== null && $this->_mdl->table) {
			$this->table = $this->_mdl->table;
		}
		$query[] = "FROM {$this->table}";

		// join
		if (!empty($querybuilder['joins'])) {
			foreach ($querybuilder['joins'] AS $join) {
				$query[] = "{$join['type']} JOIN {$join['table']} ON " . $join['column-left'] . ' = ' . $join['column-right'];
			}
		}

		// where
		$number = 0;
		if (!empty($querybuilder['where'])) {
			$where = [];

			foreach ($querybuilder['where'] as $condition) {
				$operator = strtoupper($condition['type'] ?? '=');
				$placeholder = ':' . preg_replace('/\W/', '_', $condition['column']) . '_' . $number;
				$column = $this->wrapColumn($condition['column']);

				switch ($operator) {
					case 'LIKE':
						$where[] = "{$column} LIKE {$placeholder}";
						$params[str_replace(':', '', $placeholder)] = $condition['value'];
						break;

					case 'IN':
						$placeholders = [];

						foreach ($condition['value'] as $i => $value) {
							$ph = "{$placeholder}_{$i}";
							$placeholders[] = $ph;
							$params[str_replace(':', '', $ph)] = $value;
						}

						$where[] = "{$column} IN (" . implode(', ', $placeholders) . ")";
						break;

					case 'IS NULL':
					case 'IS NOT NULL':
						$where[] = "{$column} {$operator}";
						break;

					default:
						$where[] = "{$column} {$operator} {$placeholder}";
						$params[str_replace(':', '', $placeholder)] = $condition['value'];
				}
				$number++;
			}

			$query[] = 'WHERE ' . implode(' AND ', $where);
		}

		// group by
		if (!empty($querybuilder['group'])) {
			$query[] = 'GROUP BY ' . implode(', ', $querybuilder['group']);
		}

		// order by
		if (!empty($querybuilder['order'])) {
			$order = [];

			foreach ($querybuilder['order'] as $column => $direction) {
				$direction = strtoupper($direction);
				$direction = $direction === 'DESC' ? 'DESC' : 'ASC';

				$order[] = "{$column} {$direction}";
			}

			$query[] = 'ORDER BY ' . implode(', ', $order);
		}

		// limit
		if ($querybuilder['limit'] !== null) {
			$query[] = 'LIMIT ' . (int)$querybuilder['limit'];

			if (!empty($querybuilder['offset'])) {
				$query[] = 'OFFSET ' . (int)$querybuilder['offset'];
			}
		}

		$sql = implode(' ', $query);


		$statement = $this->execute($sql, $params, 'get');
        return $statement->fetchAll(\PDO::FETCH_ASSOC);
    }

	private function wrapColumn(string $column): string {
		return implode('.', array_map(
			fn($part) => '`' . trim($part, '`') . '`',
			explode('.', $column)
		));
	}

    private static ?\PDO $pdo = null;

    private static function connection(): \PDO {
        if (self::$pdo === null) {
            self::$pdo = new \PDO(
                env('DB_TYPE') . ":host=" . env('DB_HOST') . ";dbname=" . env('DB_NAME'),
                env('DB_USERNAME'),
                env('DB_PASSWORD')
            );
            self::$pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        }
        return self::$pdo;
    }

    public function execute($query, ?array $params = null, ?string $type = null) {
        try {
            $conn = self::connection();
            $start = microtime(true);

            if ($type === null && empty($params)) {
                $affected = $conn->exec($query);
                \ALF\Debug::query($query, [], microtime(true) - $start, $affected);
                return true;
            }

            $statement = $conn->prepare($query);
            $statement->execute($params);
            \ALF\Debug::query($query, $params ?? [], microtime(true) - $start, $statement->rowCount());

            return $statement;
        } catch (PDOException $e) {
            throw new \RuntimeException('Query failed: ' . $e->getMessage(), 0, $e);
        }
    }
}