<?php
// src/Models/User.php
require_once __DIR__ . '/../config/db.php';

class User
{
    private ?int $id;
    private string $nom;
    private string $email;
    private string $password;
    private ?string $date_inscription;

    public function __construct(?int $id, string $nom, string $email, string $password, ?string $date_inscription = null)
    {
        $this->id = $id;
        $this->nom = $nom;
        $this->email = $email;
        $this->password = $password;
        $this->date_inscription = $date_inscription;
    }

    public function insert(): bool
    {
        $pdo = getPDO();
        $sql = "INSERT INTO users (nom, email, password) VALUES (:nom, :email, :password)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':nom'      => $this->nom,
            ':email'    => $this->email,
            ':password' => $this->password,
        ]);
    }

    public static function findByEmail(string $email): ?User
    {
        $pdo = getPDO();
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if ($row) {
            return new User(
                (int)$row['id'],
                $row['nom'],
                $row['email'],
                $row['password'],
                $row['date_inscription']
            );
        }

        return null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }
}
