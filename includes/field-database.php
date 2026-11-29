<?php
/** Storage adapter for this repository's parameterized INSERT/UPDATE shapes.
 * SQL remains application-owned; values are encrypted before binding to MariaDB.
 * Unsupported protected expressions fail closed instead of storing plaintext.
 */
declare(strict_types=1);
require_once __DIR__.'/field-crypto.php';

function field_sql_tokens(string $sql): array
{
    preg_match_all('/(?:\'(?:\'\'|\\\\.|[^\'\\\\])*\'|"(?:""|\\\\.|[^"\\\\])*"|`[^`]*`|@@?[a-zA-Z_][a-zA-Z0-9_.]*|:[a-zA-Z_][a-zA-Z0-9_]*|\?|[a-zA-Z_][a-zA-Z0-9_$]*|[0-9]+(?:\.[0-9]+)?|<>|!=|<=|>=|\S)/s',$sql,$m);
    return $m[0];
}
function field_sql_split(array $tokens,int $start,int $end): array
{
    $parts=[];$depth=0;$begin=$start;
    for($i=$start;$i<$end;$i++){
        if($tokens[$i]==='(')$depth++;
        if($tokens[$i]===')')$depth--;
        if($tokens[$i]===','&&$depth===0){$parts[]=[$begin,$i];$begin=$i+1;}
    }
    if($begin<$end)$parts[]=[$begin,$end];
    return $parts;
}
function field_sql_close(array $t,int $start): int
{
    $depth=0;for($i=$start;$i<count($t);$i++){if($t[$i]==='(')$depth++;if($t[$i]===')'&&--$depth===0)return $i;}
    throw new RuntimeException('Unsupported secure-storage SQL expression.');
}
function field_sql_plan(string $sql): array
{
    $t=field_sql_tokens($sql);$bindings=[];$sourceIndex=0;$changes=[];$writeRanges=[];
    $add=static function(array $spec)use(&$bindings):string{$name=':cv'.count($bindings);$bindings[$name]=$spec;return $name;};
    foreach($t as &$token)if($token==='?'||str_starts_with($token,':'))$token=$add(['source'=>$token==='?'?$sourceIndex++:ltrim($token,':')]);unset($token);
    $expr=static function(int $start,int $end,string $domain,string $op='encrypt')use(&$t,&$bindings,$add):string{
        $slice=array_slice($t,$start,$end-$start);$hex=false;
        if(count($slice)===4&&strtoupper($slice[0])==='UNHEX'&&$slice[1]==='('&&$slice[3]===')'){$hex=true;$slice=[$slice[2]];}
        if(count($slice)!==1)throw new RuntimeException('Unsupported protected field expression: '.$domain);
        $v=$slice[0];
        if(strtoupper($v)==='NULL')return 'NULL';
        if(isset($bindings[$v]))$spec=$bindings[$v];
        elseif(($v[0]??'')==="'"||($v[0]??'')==='"'){
            $quote=$v[0];$plain=substr($v,1,-1);$plain=str_replace($quote.$quote,$quote,$plain);
            $plain=preg_replace_callback('/\\\\(.)/s',static fn($m)=>match($m[1]){'n'=>"\n",'r'=>"\r",'t'=>"\t",'0'=>"\0",default=>$m[1]},$plain);$spec=['literal'=>$plain];
        }elseif(is_numeric($v))$spec=['literal'=>$v];
        else throw new RuntimeException('Unsupported protected field expression: '.$domain);
        return $add($spec+['operation'=>$op,'domain'=>$domain,'hex'=>$hex]);
    };
    $upper=array_map('strtoupper',$t);$verb=$upper[0]??'';
    $table=null;$aliases=[];
    foreach($t as $i=>$token){
        if(!in_array($upper[$i],['FROM','JOIN','UPDATE','INTO'],true))continue;
        $name=trim($t[$i+1]??'','`');
        if(!isset(FIELD_PROTECTED[$name]))continue;
        $aliases[$name]=$name;$alias=$t[$i+2]??'';if(strtoupper($alias)==='AS')$alias=$t[$i+3]??'';
        if(preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D',$alias)&&!in_array(strtoupper($alias),['SET','WHERE','JOIN','LEFT','RIGHT','INNER','ON','ORDER','GROUP','LIMIT','VALUES','FOR'],true))$aliases[$alias]=$name;
        if($table===null)$table=$name;
    }
    if($verb==='INSERT'){
        $into=array_search('INTO',$upper,true);$target=trim($t[$into+1]??'','`');
        if(isset(FIELD_PROTECTED[$target])){
            $open=$into+2;if(($t[$open]??'')!=='(')throw new RuntimeException('Secure inserts require an explicit column list.');
            $close=field_sql_close($t,$open);$columns=field_sql_split($t,$open+1,$close);
            $values=$close+1;if(($upper[$values]??'')!=='VALUES'||($t[$values+1]??'')!=='(')throw new RuntimeException('Secure inserts require explicit values.');
            $vclose=field_sql_close($t,$values+1);$items=field_sql_split($t,$values+2,$vclose);
            if(count($columns)!==count($items)||($t[$vclose+1]??'')===',')throw new RuntimeException('Unsupported secure insert shape.');
            $extraColumns=[];$extraValues=[];$lookupColumns=[];
            foreach($columns as $n=>[$a,$b]){
                if($b-$a!==1)throw new RuntimeException('Unsupported secure insert column.');
                $column=trim($t[$a],'`');if(!in_array($column,FIELD_PROTECTED[$target],true))continue;
                [$start,$end]=$items[$n];$domain=$target.'.'.$column;
                $changes[$start]=[$end,$expr($start,$end,$domain)];
                if(in_array($column,FIELD_LOOKUPS[$target]??[],true)){
                    $extraColumns[]='`'.$column.'_lookup`';$extraValues[]=$expr($start,$end,$domain,'lookup');$lookupColumns[]=$column;
                }
            }
            if($extraColumns){$changes[$close]=[$close+1,', '.implode(',',$extraColumns).')'];$changes[$vclose]=[$vclose+1,', '.implode(',',$extraValues).')'];}
            if(($upper[$vclose+1]??'')==='ON'){
                $set=$vclose+5;
                foreach(field_sql_split($t,$set,count($t)) as [$a,$b]){
                    $column=trim($t[$a]??'','`');if(!in_array($column,FIELD_PROTECTED[$target],true))continue;
                    $slice=array_slice($t,$a+2,$b-$a-2);
                    if(count($slice)===4&&strtoupper($slice[0])==='VALUES'&&trim($slice[2],'`')===$column){
                        if(in_array($column,$lookupColumns,true))$changes[$b]=[$b,', `'.$column.'_lookup`=VALUES(`'.$column.'_lookup`)'];
                    }else{
                        $changes[$a+2]=[$b,$expr($a+2,$b,$target.'.'.$column)];
                        if(in_array($column,FIELD_LOOKUPS[$target]??[],true))$changes[$b]=[$b,', `'.$column.'_lookup`='.$expr($a+2,$b,$target.'.'.$column,'lookup')];
                    }
                }
            }
            $writeRanges[]=[0,count($t)];
        }
    }elseif($verb==='UPDATE'&&isset(FIELD_PROTECTED[trim($t[1]??'','`')])){
        $target=trim($t[1],'`');$set=array_search('SET',$upper,true);$where=array_search('WHERE',$upper,true);$end=$where===false?count($t):$where;$extras=[];
        foreach(field_sql_split($t,$set+1,$end) as [$a,$b]){
            $column=trim($t[$a]??'','`');if(!in_array($column,FIELD_PROTECTED[$target],true))continue;
            if(($t[$a+1]??'')!=='=')throw new RuntimeException('Unsupported secure update expression.');
            $changes[$a+2]=[$b,$expr($a+2,$b,$target.'.'.$column)];
            if(in_array($column,FIELD_LOOKUPS[$target]??[],true))$extras[]='`'.$column.'_lookup`='.$expr($a+2,$b,$target.'.'.$column,'lookup');
        }
        if($extras)$changes[$end]=[$end,', '.implode(',',$extras)];
        $writeRanges[]=[0,$end];
    }
    // Only exact comparisons of declared searchable fields are rewritten.
    // SQL ranges/substrings/aggregates over encrypted values use explicit PHP paths.
    foreach($t as $i=>$token){
        if(!in_array($token,['=','<>','!='],true))continue;
        foreach($writeRanges as [$start,$end])if($i>=$start&&$i<$end)continue 2;
        $column=trim($t[$i-1]??'','`');$alias=($t[$i-2]??'')==='.'?trim($t[$i-3],'`'):null;
        $target=$alias!==null?($aliases[$alias]??null):$table;
        if(!$target||!in_array($column,FIELD_LOOKUPS[$target]??[],true))continue;
        $rhs=$t[$i+1]??'';
        if(!isset($bindings[$rhs])&&!is_numeric($rhs)&&!in_array($rhs[0]??'',['\'','"'],true))continue;
        $changes[$i-1]=[$i,'`'.$column.'_lookup`'];
        $changes[$i+1]=[$i+2,$expr($i+1,$i+2,$target.'.'.$column,'lookup')];
    }
    $output=[];
    for($i=0;$i<=count($t);$i++){
        if(isset($changes[$i])){[$end,$replacement]=$changes[$i];$output[]=$replacement;if($end>$i){$i=$end-1;continue;}}
        if(isset($t[$i]))$output[]=$t[$i];
    }
    $sql='';$previous='';foreach($output as $token){$sql.=($token==='('&&preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D',$previous)?'':' ').$token;$previous=$token;}$sql=ltrim($sql);$used=[];
    foreach($bindings as $name=>$spec)if(preg_match('/'.preg_quote($name,'/').'(?![0-9])/',$sql))$used[$name]=$spec;
    return [$sql,$used];
}

class FieldStatement extends PDOStatement
{
    private array $plan=[];
    private array $bound=[];
    private array $domains=[];
    protected function __construct() {}
    public function configure(array $plan):void {$this->plan=$plan;$this->domains=field_result_domains($this->queryString);}
    public function bindValue(string|int $param,mixed $value,int $type=PDO::PARAM_STR):bool
    {
        $this->bound[is_int($param)?$param-1:ltrim($param,':')]=$value;return true;
    }
    public function execute(?array $params=null):bool
    {
        $values=$params===null?$this->bound:[];
        if($params!==null)foreach($params as $key=>$v)$values[is_int($key)?$key:ltrim($key,':')]=$v;
        foreach($this->plan as $name=>$spec){
            if(array_key_exists('literal',$spec))$value=$spec['literal'];
            else {if(!array_key_exists($spec['source'],$values))throw new RuntimeException('Missing secure statement parameter.');$value=$values[$spec['source']];}
            if(($spec['hex']??false)&&$value!==null){$value=hex2bin((string)$value);if($value===false)throw new RuntimeException('Invalid binary storage value.');}
            if(($spec['operation']??'')==='encrypt')$value=field_seal($value===null?null:(string)$value,$spec['domain']);
            if(($spec['operation']??'')==='lookup')$value=field_lookup($value===null?null:(string)$value,$spec['domain']);
            parent::bindValue($name,$value,$value===null?PDO::PARAM_NULL:(is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR));
        }
        return parent::execute();
    }
    private function decodeColumn(mixed $value,int|string $column):mixed
    {
        if(is_int($column)){$meta=$this->getColumnMeta($column);$column=$meta['name']??'';}
        $allowed=$this->domains[$column]??[];
        if(!$allowed||$value===null||$value==='')return $value;
        if(!is_string($value)||!str_starts_with($value,'CVF1|'))throw new RuntimeException('Protected storage contains an unencrypted value.');
        $parts=explode('|',$value,4);
        if(!in_array($parts[2]??'',$allowed,true))throw new RuntimeException('Stored data domain authentication failed.');
        return field_open($value,$parts[2]);
    }
    private function decodeRow(mixed $row):mixed
    {
        if(!is_array($row))return $row;
        foreach($row as $key=>$value)$row[$key]=$this->decodeColumn($value,$key);
        return $row;
    }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed
    {return $this->decodeRow(parent::fetch($mode,$cursorOrientation,$cursorOffset));}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array
    {
        $rows=parent::fetchAll($mode,...$args);
        if($mode===PDO::FETCH_COLUMN)return array_map(fn($v)=>$this->decodeColumn($v,$args[0]??0),$rows);
        if($mode===PDO::FETCH_KEY_PAIR){foreach($rows as $k=>$v)$rows[$k]=$this->decodeColumn($v,1);return $rows;}
        return array_map(fn($row)=>$this->decodeRow($row),$rows);
    }
    public function fetchColumn(int $column=0):mixed {$v=parent::fetchColumn($column);return $v===false?false:$this->decodeColumn($v,$column);}

}
class FieldPDO extends PDO
{
    public function prepare(string $query,array $options=[]):PDOStatement|false
    {
        [$sql,$plan]=field_sql_plan($query);$statement=parent::prepare($sql,$options);
        if($statement instanceof FieldStatement)$statement->configure($plan);
        return $statement;
    }
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false
    {
        $s=$this->prepare($query);$s->execute();if($fetchMode!==null)$s->setFetchMode($fetchMode,...$fetchModeArgs);return $s;
    }
    public function exec(string $statement):int|false
    {
        if(preg_match('/^\s*(INSERT\s+(?:IGNORE\s+)?INTO|UPDATE|DELETE\s+FROM)\s+`?('.implode('|',array_keys(FIELD_PROTECTED)).')`?\b/i',$statement)){$s=$this->prepare($statement);$s->execute();return $s->rowCount();}
        return parent::exec($statement);
    }
}

/** Resolve only explicitly selected protected columns; public strings are never decryption inputs. */
function field_result_domains(string $sql): array
{
    $t=field_sql_tokens($sql);$u=array_map('strtoupper',$t);if(($u[0]??'')!=='SELECT')return [];
    $aliases=[];$base=null;
    foreach($t as $i=>$token)if(in_array($u[$i],['FROM','JOIN'],true)){
        $table=trim($t[$i+1]??'','`');if(!isset(FIELD_PROTECTED[$table]))continue;
        $aliases[$table]=$table;$base??=$table;$alias=$t[$i+2]??'';
        if(strtoupper($alias)==='AS')$alias=$t[$i+3]??'';
        if(preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D',$alias)&&!in_array(strtoupper($alias),['WHERE','JOIN','LEFT','RIGHT','INNER','ON','ORDER','GROUP','LIMIT','FOR'],true))$aliases[$alias]=$table;
    }
    $depth=0;$from=count($t);
    foreach($t as $i=>$token){if($token==='(')$depth++;if($token===')')$depth--;if($depth===0&&$u[$i]==='FROM'){$from=$i;break;}}
    $domains=[];
    foreach(field_sql_split($t,1,$from) as [$a,$b]){
        $tokens=array_slice($t,$a,$b-$a);if(strtoupper($tokens[0]??'')==='DISTINCT')array_shift($tokens);
        $alias=null;
        for($i=count($tokens)-2;$i>=0;$i--)if(strtoupper($tokens[$i])==='AS'&&$i===count($tokens)-2){$alias=trim($tokens[$i+1],'`');$tokens=array_slice($tokens,0,$i);break;}
        if($tokens===['*']&&$base){foreach(FIELD_PROTECTED[$base] as $col)$domains[$col]=[$base.'.'.$col];continue;}
        if(count($tokens)===3&&$tokens[1]==='.'&&$tokens[2]==='*'){
            $table=$aliases[trim($tokens[0],'`')]??null;if($table)foreach(FIELD_PROTECTED[$table] as $col)$domains[$col]=[$table.'.'.$col];continue;
        }
        if(count($tokens)===1){$col=trim($tokens[0],'`');if($base&&in_array($col,FIELD_PROTECTED[$base],true))$domains[$alias??$col]=[$base.'.'.$col];continue;}
        if(count($tokens)===3&&$tokens[1]==='.'){
            $col=trim($tokens[2],'`');$table=$aliases[trim($tokens[0],'`')]??null;
            if($table&&in_array($col,FIELD_PROTECTED[$table],true))$domains[$alias??$col]=[$table.'.'.$col];continue;
        }
        // Only value-selecting functions can return an encrypted field unchanged.
        if(!$alias||!in_array(strtoupper($tokens[0]??''),['COALESCE','NULLIF','MIN','MAX'],true))continue;
        $allowed=[];
        foreach($tokens as $i=>$tok){
            if(($tokens[$i+1]??'')==='.'&&isset($tokens[$i+2])){
                $table=$aliases[trim($tok,'`')]??null;$col=trim($tokens[$i+2],'`');
                if($table&&in_array($col,FIELD_PROTECTED[$table],true))$allowed[]=$table.'.'.$col;
            }elseif(($tokens[$i-1]??'')!=='.'&&($tokens[$i+1]??'')!=='('&&$base&&in_array(trim($tok,'`'),FIELD_PROTECTED[$base],true))$allowed[]=$base.'.'.trim($tok,'`');
        }
        if($allowed)$domains[$alias]=array_values(array_unique($allowed));
    }
    return $domains;
}
