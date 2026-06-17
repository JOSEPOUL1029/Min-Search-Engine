 <?php

$host="localhost";
$port="5432";
$dbname="search_engine";
$user="postgres";
$password="1234";

try{
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname"
    ,
    $user,
    $password,
    
    [
        PDO::ATTR_ERRMODE=>
        PDO::ERRMODE_EXCEPTION
    ]
    );
}
catch(PDOException$e){
    echo "Error! ". $e->getMessage();
}
 ?>