<?php

namespace app\models;

use PDO;

/**
 * Classe de base abstraite pour tous les modèles DAO
 * Fournit des méthodes communes pour interagir avec la base de données
 */
abstract class BaseModel
{
    protected $table;
    protected $pk;
    protected $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Récupérer tous les enregistrements
     */
    public function getAll(int $limit = 0, int $offset = 0): array
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer un enregistrement par ID
     */
    public function getById($id): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->pk} = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Créer un nouvel enregistrement
     */
    public function create(array $data): string
    {
        $cols = array_keys($data);
        $placeholders = array_fill(0, count($cols), '?');
        $sql = "INSERT INTO {$this->table} (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));
        return $this->db->lastInsertId();
    }

    /**
     * Mettre à jour un enregistrement
     */
    public function update($id, array $data): int
    {
        $ancienRole = null;
        if ($this->table === 'Utilisateur' && array_key_exists('idRole', $data)) {
            $roleStmt = $this->db->prepare('SELECT idRole FROM Utilisateur WHERE id = ?');
            $roleStmt->execute([$id]);
            $ancienRole = $roleStmt->fetchColumn();
        }
        $cols = array_keys($data);
        $sets = array_map(function ($c) {
            return "{$c} = ?"; }, $cols);
        $sql = "UPDATE {$this->table} SET " . implode(',', $sets) . " WHERE {$this->pk} = ?";
        $params = array_merge(array_values($data), [$id]);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $changed = $stmt->rowCount();
        if (
            $changed > 0 && $this->table === 'Utilisateur' && $ancienRole !== false &&
            $ancienRole !== null && (int) $ancienRole !== (int) ($data['idRole'] ?? $ancienRole)
        ) {
            $actorId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            (new AuditLog($this->db))->enregistrer(
                'CHANGEMENT_ROLE',
                $actorId,
                'Utilisateur',
                (int) $id,
                'idRole ' . (int) $ancienRole . ' → ' . (int) $data['idRole']
            );
        }
        return $changed;
    }

    /**
     * Supprimer un enregistrement
     */
    public function delete($id): int
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->pk} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount();
        if ($deleted > 0 && is_scalar($id)) {
            $actorId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            (new AuditLog($this->db))->enregistrer(
                'SUPPRESSION_DEFINITIVE',
                $actorId,
                (string) $this->table,
                (int) $id
            );
        }
        return $deleted;
    }

    /**
     * Compter les enregistrements
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $result['total'];
    }

    /**
     * Vérifier si un enregistrement existe
     */
    public function exists($id): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$this->pk} = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch() !== false;
    }


    public function existsBy(string $column, $value): bool {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$column} = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$value]);

        return $stmt->fetch() !== false;
    }
}
