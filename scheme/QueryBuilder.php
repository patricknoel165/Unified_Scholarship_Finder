<?php
defined('APP_ROOT') OR exit('No direct script access allowed');

trait QueryBuilder
{

    private function resetQuery()
    {
        $this->table = NULL;
        $this->columns = NULL;
        $this->sql = NULL;
        $this->bindValues = array();
        $this->limit = NULL;
        $this->offset = NULL;
        $this->orderBy = NULL;
        $this->groupBy = NULL;
        $this->having = NULL;
        $this->getSQL = NULL;
        $this->where = NULL;
        $this->join = NULL;
        $this->rowCount = 0;
        $this->lastIDInserted = 0;
    }

    public function count()
    {
        $sql = "SELECT COUNT(*) AS count FROM {$this->table}" . $this->where;
        $stmt = $this->raw($sql, $this->bindValues);
        $result = $stmt->fetch();

        $this->resetQuery();

        return $result['count'] ?? 0;
    }

    public function bulk_insert($records)
    {
        if (empty($records)) {
            return false;
        }
        
        $columns = array_keys($records[0]);
        foreach ($columns as $column) {
            $this->validate_identifier($column);
        }
        $placeholders = rtrim(str_repeat('(' . rtrim(str_repeat('?, ', count($columns)), ', ') . '), ', count($records)), ', ');
        $this->bindValues = [];
        
        foreach ($records as $record) {
            $this->bindValues = array_merge($this->bindValues, array_values($record));
        }
        
        $this->sql = "INSERT INTO {$this->table} (" . implode(',', $columns) . ") VALUES $placeholders";
        return $this->exec();
    }

    public function bulk_update($records, $primaryKey = 'id') 
    {
        if (empty($records)) {
            return false;
        }
    
        $this->sql = '';
        $this->bindValues = [];
        $ids = [];
        $updates = [];
    
        $columns = array_keys($records[0]);
        $columns = array_diff($columns, [$primaryKey]);
    
        foreach ($columns as $column) {
            $this->validate_identifier($column);
            $cases = [];
            $params = [];
            
            foreach ($records as $record) {
                $id = $record[$primaryKey];
                $value = $record[$column] ?? null;
                
                $cases[] = "WHEN ? THEN ?";
                $params[] = $id;
                $params[] = $value;
                
                if (!in_array($id, $ids)) {
                    $ids[] = $id;
                }
            }
            
            $caseStatement = "$column = CASE $primaryKey " . implode(' ', $cases) . " ELSE $column END";
            $updates[] = $caseStatement;
            $this->bindValues = array_merge($this->bindValues, $params);
        }
    
        $this->sql = "UPDATE {$this->table} SET " . implode(', ', $updates) . 
                    " WHERE $primaryKey IN (" . implode(',', array_fill(0, count($ids), '?')) . ")";
        $this->bindValues = array_merge($this->bindValues, $ids);
    
        return $this->exec();
    }

    public function delete()
    {
        $this->sql = "DELETE FROM {$this->table}";

        return $this->exec();
    }

    public function update($fields = [])
    {
        $set = '';
        $values = [];
        $field_array = [];

        foreach ($fields as $column => $field) {
            $this->validate_identifier($column);
            $values[] = $column . ' = ?';
            $field_array[] = $field;
        }
        $this->bindValues = array_merge($field_array, $this->bindValues);

        $set .= implode(', ', $values);

        $this->sql = "UPDATE {$this->table} SET {$set}";

        return $this->exec();
    }

    public function insert($fields = [])
    {
        $keys = implode(', ', array_keys($fields));
        $values = '';
        $x = 1;
        foreach ($fields as $field => $value) {
            $this->validate_identifier($field);
            $values .='?';
            $this->bindValues[] =  $value;
            if ($x < count($fields)) {
                $values .=', ';
            }
            $x++;
        }

        $this->sql = "INSERT INTO {$this->table} ({$keys}) VALUES ({$values})";

        return $this->exec();
    }

    public function last_id()
    {
        return $this->lastIDInserted;
    }

    public function table($table_name)
    {
        $this->validate_identifier(($table_name));
        $this->resetQuery();
        $this->table = $this->dbprefix.$table_name;
        return $this;
    }

    public function select($columns)
    {
        $columns = explode(',', $columns);
        foreach ($columns as $key => $column) {
            $this->validate_identifier($column);
            $columns[$key] = trim($column);
        }

        $columns = implode(', ', $columns);

        $this->columns = "{$columns}";
        return $this;
    }

    public function _sql_function($column, $alias = null, $type = 'MAX')
    {
        $this->validate_identifier($column);

        if( ! in_array($type, array('MAX', 'MIN', 'SUM', 'COUNT', 'AVG', 'DISTINCT'))) {
            throw new RuntimeException('Invalid function type: ' . $type);
        }

        $function = $type . '(' . $column . ')' . (! is_null($alias) ? ' AS ' . $alias : '');
        $this->columns = ( is_null($this->columns) ? $function : $this->columns . ', ' . $function);

        return $this;
    }

    public function select_max($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'MAX');
    }

    public function select_min($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'MIN');
    }

    public function select_sum($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'SUM');
    }

    public function select_count($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'COUNT');
    }

    public function select_avg($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'AVG');
    }

    public function select_distinct($column, $alias = null)
    {
        return $this->_sql_function($column, $alias, $type = 'DISTINCT');
    }

    public function join($table_name, $cond, $type = '')
    {
        $this->join = (is_null($this->join))
            ? ' ' . $type . 'JOIN' . ' ' . $this->dbprefix.$table_name . ' ON ' . $cond
            : $this->join . ' ' . $type . 'JOIN' . ' ' . $this->dbprefix.$table_name . ' ON ' . $cond;

        return $this;
    }

    public function inner_join($table_name, $cond)
    {
        return $this->join($table_name, $cond, 'INNER ');
    }

    public function left_join($table_name, $cond)
    {
        $this->join($table_name, $cond, 'LEFT ');

        return $this;
    }

    public function right_join($table_name, $cond)
    {
        $this->join($table_name, $cond, 'RIGHT ');

        return $this;
    }

    public function full_outer_join($table_name, $cond)
    {
        $this->join($table_name, $cond, 'FULL OUTER ');

        return $this;
    }

    public function left_outer_join($table_name, $cond)
    {
        $this->join($table_name, $cond, 'LEFT OUTER ');

        return $this;
    }

    public function right_outer_join($table_name, $cond)
    {
        $this->join($table_name, $cond, 'RIGHT OUTER ');

        return $this;
    }

    public function grouped(Closure $obj)
    {
        $this->grouped = true;
        call_user_func_array($obj, [$this]);
        $this->where .= ')';

        return $this;
    }

    public function where($where, $op = null, $val = null, $type = '', $andOr = 'AND')
    {
        if (is_array($where) && ! empty($where)) {
            $_where = [];
            foreach ($where as $column => $data) {
                $this->validate_identifier($column);
                $_where[] = $type . $column . ' = ?';
                $this->bindValues[] = $data;
            }
            $where = implode(' ' . $andOr . ' ', $_where);
        } else {
            $this->validate_identifier($where);
            if (is_null($where) || empty($where)) {
                return $this;
            }

            if (is_array($op)) {
                $params = explode('?', $where);
                $_where = '';
                foreach ($params as $key => $value) {
                    if (! empty($value)) {
                        $_where .= $type . $value . (isset($op[$key]) ? ' ? ' : '');
                        $this->bindValues[] = $op[$key];
                    }
                }
                $where = $_where;
            } elseif (! in_array($op, $this->operators) || $op == false) {
                $where = $type . $where . ' = ?';
                $this->bindValues[] = $op;
            } else {
                $where = $type . $where . ' ' . $op . ' ?';
                $this->bindValues[] = $val;
            }
        }

        if ($this->grouped) {
            $where = '(' . $where;
            $this->grouped = false;
        }

        $this->where = (is_null($this->where))
            ? ' WHERE ' . $where
            : $this->where . ' ' . $andOr . ' ' . $where;

        return $this;
    }

    public function or_where($where, $op = null, $val = null)
    {
        $this->where($where, $op, $val, '', 'OR');

        return $this;
    }

    public function not_where($where, $op = null, $val = null)
    {
        $this->where($where, $op, $val, 'NOT ', 'AND');

        return $this;
    }

    public function or_not_where($where, $op = null, $val = null)
    {
        $this->where($where, $op, $val, 'NOT ', 'OR');

        return $this;
    }

    public function where_null($where)
    {
        $where = $where . ' IS NULL';
        $this->where = (is_null($this->where))
            ? ' WHERE ' . $where
            : $this->where . ' ' . 'AND ' . $where;

        return $this;
    }

    public function where_not_null($where)
    {
        $where = $where . ' IS NOT NULL';
        $this->where = (is_null($this->where))
            ? ' WHERE ' . $where
            : $this->where . ' ' . 'AND ' . $where;

        return $this;
    }

    public function like($field, $data, $type = '', $andOr = 'AND')
    {
        $this->validate_identifier($field);
        $this->bindValues[] = $data;
        $where = $field . ' ' . $type . 'LIKE ?';

        if ($this->grouped) {
            $where = '(' . $where;
            $this->grouped = false;
        }

        $this->where = (is_null($this->where))
            ? ' WHERE ' . $where
            : $this->where . ' ' . $andOr . ' ' . $where;

        return $this;
    }

    public function or_like($field, $data)
    {
        return $this->like($field, $data, '', 'OR');
    }

    public function not_like($field, $data)
    {
        return $this->like($field, $data, 'NOT ', 'AND');
    }

    public function or_not_like($field, $data)
    {
        return $this->like($field, $data, 'NOT ', 'OR');
    }

    public function between($field, $value1, $value2, $type = '', $andOr = 'AND')
    {
        $this->validate_identifier($field);
        $this->bindValues[] = $value1;
        $this->bindValues[] = $value2;
        $where = '(' . $field . ' ' . $type . 'BETWEEN ?  AND ?)';

        if ($this->grouped) {
            $where = '(' . $where;
            $this->grouped = false;
        }

        $this->where = (is_null($this->where))
            ? ' WHERE ' . $where
            : $this->where . ' ' . $andOr . ' ' . $where;

        return $this;
    }

    public function not_between($field, $value1, $value2)
    {
        return $this->between($field, $value1, $value2, 'NOT ', 'AND');
    }

    public function or_between($field, $value1, $value2)
    {
        return $this->between($field, $value1, $value2, '', 'OR');
    }

    public function or_not_between($field, $value1, $value2)
    {
        return $this->between($field, $value1, $value2, 'NOT ', 'OR');
    }

    public function in($field, array $keys, $type = '', $andOr = 'AND')
    {
        $this->validate_identifier($field);
        if (!empty($keys)) {
            $placeholders = implode(', ', array_fill(0, count($keys), '?'));
            foreach ($keys as $v) {
                $this->bindValues[] = $v;
            }

            $where = "$field {$type}IN ($placeholders)";

            if ($this->grouped) {
                $where = '(' . $where;
                $this->grouped = false;
            }

            $this->where = is_null($this->where)
                ? ' WHERE ' . $where
                : $this->where . ' ' . $andOr . ' ' . $where;
        }

        return $this;
    }

    public function not_in($field, array $keys)
    {
        $this->in($field, $keys, 'NOT ', 'AND');

        return $this;
    }

    public function or_in($field, array $keys)
    {
        $this->in($field, $keys, '', 'OR');

        return $this;
    }

    public function or_not_in($field, array $keys)
    {
        $this->in($field, $keys, 'NOT ', 'OR');

        return $this;
    }

    public function limit($limit, $end = null)
    {
        $driver = $this->driver;  

        if ($end === null) {
             
            switch ($driver) {
                case 'mysql':
                case 'pgsql':
                case 'sqlite':
                    $this->limit = " LIMIT $limit";
                    break;
                case 'sqlsrv':
                     
                    $this->limit = " OFFSET 0 ROWS FETCH NEXT $limit ROWS ONLY";
                    break;
            }
        } else {
             
            switch ($driver) {
                case 'mysql':
                    $this->limit = " LIMIT $limit, $end";
                    break;
                case 'pgsql':
                case 'sqlite':
                    $this->limit = " LIMIT $end OFFSET $limit";
                    break;
                case 'sqlsrv':
                    $this->limit = " OFFSET $limit ROWS FETCH NEXT $end ROWS ONLY";
                    break;
            }
        }

        return $this;
    }

    public function offset($offset)
    {
        $this->offset = ' OFFSET ';
        $this->offset .= $offset;

        return $this;
    }

    public function pagination($records_per_page, $page)
    {
        $offset = ($page - 1) * $records_per_page;

        $this->limit = ' LIMIT '.$offset.', '.$records_per_page;

        return $this;
    }

    public function order_by($field_name, $order = null)
    {
        $field_name = trim($field_name);
        $this->validate_identifier($field_name);

        $this->orderBy = ' ORDER BY ';
        if (! is_null($order)) {
            $this->orderBy .= $field_name . ' ' . strtoupper($order);
        } else {
            $this->orderBy .= stristr($field_name, ' ') || strtolower($field_name) === 'rand()'
                ? $field_name
                : $field_name . ' ASC';
        }

        return $this;
    }

    public function group_by($groupBy)
    {
        $this->groupBy = ' GROUP BY ';

        if (is_array($groupBy)) {
            foreach ($groupBy as $column) {
                $this->validate_identifier($column);
            }
            $this->groupBy .= implode(', ', $groupBy);
        } else {
            $this->validate_identifier($groupBy);
            $this->groupBy .= $groupBy;
        }

        return $this;
    }

    public function having($field, $op = null, $val = null)
    {
        $this->validate_identifier($field);
        $this->having = ' HAVING ';
        if (is_array($op)) {
            $fields = explode('?', $field);
            $where = '';
            foreach ($fields as $key => $value) {
                if (! empty($value)) {
                    $where .= $value . (isset($op[$key]) ? ' ? ' : '');
                    $this->bindValues[] = $op[$key];
                }
            }
            $this->having .= $where;
        } elseif (! in_array($op, $this->operators)) {
            $this->having .= $field . ' > ' . ' ? ';
            $this->bindValues[] = $op;
        } else {
            $this->having .= $field . ' ' . $op . ' ' . ' ? ';
            $this->bindValues[] = $val;
        }

        return $this;
    }

    private function buildQuery()
    {
        if ( $this->columns !== NULL ) {
            $select = $this->columns;
        }else{
            $select = "*";
        }

        $this->sql = "SELECT $select FROM {$this->table}";
        if ($this->join !== NULL) {
            $this->sql .= $this->join;
        }

        if ($this->where !== NULL) {
            $this->sql .= $this->where;
        }

        if ($this->groupBy !== NULL) {
            $this->sql .= $this->groupBy;
        }

        if ($this->having !== NULL) {
            $this->sql .= $this->having;
        }

        if ($this->orderBy !== NULL) {
            $this->sql .= $this->orderBy;
        }

        if ($this->limit !== NULL) {
            $this->sql .= $this->limit;
        }

        if ($this->offset !== NULL) {
            $this->sql .= $this->offset;
        }
    }

    public function get($mode = PDO::FETCH_ASSOC)
    {
        $this->buildQuery();
        $this->getSQL = $this->sql;
        try {
            $stmt = $this->db->prepare($this->sql);
            $stmt->execute($this->bindValues);
            $this->rowCount = $stmt->rowCount();
            $result = $stmt->fetch($mode);
            $this->resetQuery();
            return $result;
        } catch (Exception $e) {
            http_response_code(500);
            $error = $e->getMessage() . "<br>Query:  $this->getSQL";
            include dirname(__DIR__) . '/app/views/errors/500.php';
            exit;
        }
    }

    public function get_all($mode = PDO::FETCH_ASSOC)
    {
        $this->buildQuery();
        $this->getSQL = $this->sql;
        try {
            $stmt = $this->db->prepare($this->sql);
            $stmt->execute($this->bindValues);
            $this->rowCount = $stmt->rowCount();
            $result = $stmt->fetchAll($mode);
            $this->resetQuery();
            return $result;
        } catch (Exception $e) {
            http_response_code(500);
            $error = $e->getMessage() . "<br>Query:  $this->getSQL";
            include dirname(__DIR__) . '/app/views/errors/500.php';
            exit;
        }
    }

    public function get_sql()
    {
        return $this->getSQL;
    }

    public function get_values()
    {
        return $this->bindValues;
    }

    public function row_count()
    {
        return $this->rowCount;
    }

    public function increment($column, $amount = 1)
    {
        $this->validate_identifier($column);
        $this->sql = "UPDATE {$this->table} SET {$column} = {$column} + ?";
        $this->bindValues = array_merge([$amount], $this->bindValues);

        return $this->exec();
    }

    public function decrement($column, $amount = 1)
    {
        $this->validate_identifier($column);
        $this->sql = "UPDATE {$this->table} SET {$column} = {$column} - ?";
        $this->bindValues = array_merge([$amount], $this->bindValues);

        return $this->exec();
    }

}

