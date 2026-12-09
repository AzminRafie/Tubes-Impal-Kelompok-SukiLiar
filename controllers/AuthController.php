<?php

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private ?string $tokenSesi;
    private ?string $waktuLogin;
    private ?PDO $db = null;
    private ?string $lastError = null;

    public function __construct(?string $tokenSesi = null, ?string $waktuLogin = null, ?PDO $pdo = null) {
        $this->tokenSesi = $tokenSesi;
        $this->waktuLogin = $waktuLogin;
        if ($pdo !== null) {
            $this->db = $pdo;
        } elseif (function_exists('db')) {
            $this->db = db();
        }
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    // +boolean register(User data)
    public function register(User $data): bool {
        $this->lastError = null;
        if (!$this->db) {
            $this->lastError = 'Koneksi database tidak tersedia.';
            return false;
        }

        $nama  = trim((string)$data->getNama());
        $email = trim((string)$data->getEmail());
        $pass  = trim((string)$data->getPassword());
        $role  = $data->getRole() ?: 'customer';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $this->lastError = 'Data registrasi tidak valid.';
            return false;
        }

        $cek = $this->db->prepare('SELECT user_id FROM user WHERE email = :email LIMIT 1');
        $cek->execute([':email' => $email]);
        if ($cek->fetch()) {
            $this->lastError = 'Email sudah terdaftar.';
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO user (nama, email, password, security_question, security_answer, role)
             VALUES (:nama, :email, :pass, :sq, :sa, :role)'
        );
        $ok = $stmt->execute([
            ':nama'  => $nama,
            ':email' => $email,
            ':pass'  => $pass,
            ':sq'    => $data->getSecurityQuestion(),
            ':sa'    => $data->getSecurityAnswer(),
            ':role'  => $role,
        ]);
        if ($ok) {
            $data->setUserId((int)$this->db->lastInsertId());
        }
        return $ok;
    }

    // +boolean login(String email, String pass)
    public function login(string $email, string $pass): bool {
        $this->lastError = null;
        if (!$this->db) {
            $this->lastError = 'Koneksi database tidak tersedia.';
            return false;
        }

        $email = trim($email);
        $pass  = trim($pass);
        if ($email === '' || $pass === '') {
            $this->lastError = 'Email dan password tidak boleh kosong.';
            return false;
        }

        $stmt = $this->db->prepare('SELECT * FROM user WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if (!$row || $pass !== $row['password']) {
            $this->lastError = $row ? 'Password salah.' : 'Email tidak ditemukan.';
            return false;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['nama']    = $row['nama'];
        $_SESSION['email']   = $row['email'];
        $_SESSION['role']    = $row['role'];

        $this->tokenSesi  = session_id();
        $this->waktuLogin = date('Y-m-d H:i:s');
        return true;
    }

    // +void logout()
    public function logout(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_unset();
        session_destroy();
        $this->tokenSesi = null;
        $this->waktuLogin = null;
    }

    // Getters and Setters
    public function getTokenSesi(): ?string {
        return $this->tokenSesi;
    }

    public function setTokenSesi(?string $tokenSesi): void {
        $this->tokenSesi = $tokenSesi;
    }

    public function getWaktuLogin(): ?string {
        return $this->waktuLogin;
    }

    public function setWaktuLogin(?string $waktuLogin): void {
        $this->waktuLogin = $waktuLogin;
    }
}
