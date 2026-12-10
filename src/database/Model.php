<?php

namespace ALF\database;


class Model
{
	use \ALF\traits\Inflator;

    public string $table = '';

    public array $columns = [];

    public bool $timestamps = true;

    public bool $softDeletes = false;

	public array $_data = [];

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

    public function hasOne(String $class, $columnname = null) {
        $mdl = new $class;

        if ($columnname === null) {
            $columnname = $mdl->getTable() . '_id';
        }

        // @TODO: haal de relatie-item op
        return null;
    }

    public function hasMany(String $class, $columnname = null) {
        $mdl = new $class;
        if ($columnname === null) {
            $columnname = $this->getTable() . '_id';
        }

        // @TODO: haal de relatie-items op
        return null;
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
		return $this->_data[$name];
	}

	public function __isset($name) {
		return isset($this->_data[$name]);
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

        throw new \Exception('Could not load ' . $name . ' of class ' . __CLASS__ . ' because it does not exist');
    }
}