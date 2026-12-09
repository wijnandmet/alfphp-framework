<?php

namespace ALF\database;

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
		$item = $this->order('id', 'DESC')->limit(1)->get();
		return $item[0] ?? null;
	}

	public function get() {
		$results = $this->_get_query($this->_querybuilder);

		if ($this->_mdl !== null) {
			$list = [];
			if (!empty($results)) {
				foreach ($results AS $result) {
					$model = clone $this->_mdl;
					$model->_data = $result;
					$list[] = $model;
				}
			}
			return $list;
		}

		return $results;
    }

	public function table(string $table) {
		$this->table = $table;
		return $this;
	}

	public function where($key, $value, $type = '=') {
		$this->_querybuilder['where'][] = ['column' => $key, 'value' => $value, 'type' => $type];
		return $this;
	}



	public function join($table, $keyValues) {
		$this->_querybuilder['joins'][$table] = [
			'keyValues' => $keyValues
		];
		return $this;
	}

	public function select($keyValues) {
		$this->_querybuilder['select'] = [...$this->_querybuilder['select'], $keyValues];
		return $this;
	}

	public function order(string $order) {
		$this->_querybuilder['order'][] = $order;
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


    public function save(Model $model, array $data) {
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

				switch ($operator) {
					case 'LIKE':
						$where[] = "`{$condition['column']}` LIKE {$placeholder}";
						$params[str_replace(':', '', $placeholder)] = $condition['value'];
						break;

					case 'IN':
						$placeholders = [];

						foreach ($condition['value'] as $i => $value) {
							$ph = "{$placeholder}_{$i}";
							$placeholders[] = $ph;
							$params[str_replace(':', '', $ph)] = $value;
						}

						$where[] = "`{$condition['column']}` IN (" . implode(', ', $placeholders) . ")";
						break;

					case 'IS NULL':
					case 'IS NOT NULL':
						$where[] = "`{$condition['column']}` {$operator}";
						break;

					default:
						$where[] = "`{$condition['column']}` {$operator} {$placeholder}";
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

    public function execute($query, array $params = null, string $type = null) {
        try {
            $conn = new \PDO(env('DB_TYPE') . ":host=". env('DB_HOST') . ";dbname=" . env('DB_NAME'), env('DB_USERNAME'), env('DB_PASSWORD'));
            $conn->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);


            // Direct interpolation for schema name (ensure $dbName is whitelisted/sanitized)

            if ($type === null && empty($params)) {
                $conn->exec($query);
                return true;
            }

            $statement = $conn->prepare($query);
            $statement->execute($params);

            return $statement;
        } catch (PDOException $e) {
            throw new \RuntimeException('Query failed: ' . $e->getMessage(), 0, $e);
        }
    }
}