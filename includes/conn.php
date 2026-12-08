<?php
	require_once __DIR__ . '/config.php';

Class Database{
 
	private $server;
	private $username;
	private $password;
	private $options  = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false);
	protected $conn;
 	
	public function open(){
 		try{
			$host = app_env('DB_HOST', 'localhost');
			$port = app_env('DB_PORT', '3306');
			$name = app_env('DB_NAME', 'ecomm');
			$this->server = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
			$this->username = app_env('DB_USER', 'root');
			$this->password = app_env('DB_PASSWORD', '');
 			$this->conn = new PDO($this->server, $this->username, $this->password, $this->options);
 			return $this->conn;
 		}
		catch (PDOException $e){
			error_log('Database connection failed: ' . $e->getMessage());
			throw $e;
 		}
 
    }
 
	public function close(){
   		$this->conn = null;
 	}
 
}

$pdo = new Database();
 
?>
