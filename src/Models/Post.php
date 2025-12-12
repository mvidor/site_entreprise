<?php
// src/Models/Post.php
require_once __DIR__ . '/../config/db.php';

class Post
{
    private ?int $id;
    private string $titre;
    private string $contenu;
    private int $utilisateur_id;
    private ?string $date_publication;

    public function __construct(?int $id, string $titre, string $contenu, int $utilisateur_id, ?string $date_publication = null)
    {
        $this->id = $id;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->utilisateur_id = $utilisateur_id;
        $this->date_publication = $date_publication;
    }

    public function insert(): bool
    {
        $pdo = getPDO();
        $sql = "INSERT INTO posts (titre, contenu, utilisateur_id) 
                VALUES (:titre, :contenu, :utilisateur_id)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':titre'          => $this->titre,
            ':contenu'        => $this->contenu,
            ':utilisateur_id' => $this->utilisateur_id,
        ]);
    }

    public static function findAllWithAuthor(): array
    {
        $pdo = getPDO();
        $sql = "SELECT p.*, u.nom AS auteur
                FROM posts p
                JOIN users u ON p.utilisateur_id = u.id
                ORDER BY p.date_publication DESC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $pdo = getPDO();
        $sql = "SELECT * FROM posts WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function update(int $id, string $titre, string $contenu, int $utilisateur_id): bool
    {
        $pdo = getPDO();
        $sql = "UPDATE posts
                SET titre = :titre, contenu = :contenu
                WHERE id = :id AND utilisateur_id = :utilisateur_id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':titre'          => $titre,
            ':contenu'        => $contenu,
            ':id'             => $id,
            ':utilisateur_id' => $utilisateur_id,
        ]);
    }

    public static function delete(int $id, int $utilisateur_id): bool
    {
        $pdo = getPDO();
        $sql = "DELETE FROM posts
                WHERE id = :id AND utilisateur_id = :utilisateur_id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id'             => $id,
            ':utilisateur_id' => $utilisateur_id,
        ]);
    }
}
