<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class User {
    private $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public function findByEmail(string $email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function findById(int $id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $sql = "INSERT INTO users (nama, email, password, role, foto_profil)
                VALUES (:nama, :email, :password, :role, :foto_profil)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nama'        => $data['nama'],
            ':email'       => $data['email'],
            ':password'    => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role'        => $data['role'] ?? 'staff',
            ':foto_profil' => $data['foto_profil'] ?? null
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateFotoProfil(int $id, ?string $fotoPath): bool {
        $stmt = $this->db->prepare("UPDATE users SET foto_profil = :foto_profil WHERE id = :id");
        return $stmt->execute([
            ':id'          => $id,
            ':foto_profil' => $fotoPath
        ]);
    }
}
