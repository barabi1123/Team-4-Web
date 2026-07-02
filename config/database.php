<?php


class Database {

    private $host = 'localhost';

    private $dbname = 'nhom4_premium';

    private $username = 'root';

    private $password = "";

    public $pdo;



    public function __construct() {

        try {

            // PDO: lớp truy cập database an toàn, hỗ trợ prepared statement chống SQL injection

            $this->pdo = new PDO(

                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",

                $this->username,

                $this->password,

                [

                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // Ném exception khi lỗi SQL

                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Trả về mảng kết hợp tên cột

                ]

            );

            $this->pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

        } catch (PDOException $e) {

            die('Lỗi kết nối database: ' . $e->getMessage());

        }

    }

}



// Biến $pdo dùng trực tiếp ở các file khác (không cần tạo lại kết nối)

$db = new Database();

$pdo = $db->pdo;


