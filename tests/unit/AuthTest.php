<?php

use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    private $testUsername = 'test_user_auth';
    private $testEmail = 'test_user_auth@simrs.local';
    private $testPassword = 'Password123!';
    private $userId = null;

    protected function setUp(): void
    {
        Database::beginTransaction();

        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        $_SESSION = [];

        $hashedPassword = Auth::hashPassword($this->testPassword);
        $this->userId = Database::insert('users', [
            'username' => $this->testUsername,
            'email' => $this->testEmail,
            'password' => $hashedPassword,
            'full_name' => 'Test User Auth',
            'is_active' => 1
        ]);
        
        $role = Database::fetchOne("SELECT id FROM roles WHERE name = 'admin' LIMIT 1");
        if ($role) {
            Database::insert('user_roles', [
                'user_id' => $this->userId,
                'role_id' => $role['id']
            ]);
        }
    }

    protected function tearDown(): void
    {
        Database::rollback();
        $_SESSION = [];
    }

    public function testPasswordHashingAndVerification()
    {
        $password = 'SecretPass123!';
        $hash = Auth::hashPassword($password);
        
        $this->assertNotEmpty($hash);
        $this->assertTrue(Auth::verifyPassword($password, $hash));
        $this->assertFalse(Auth::verifyPassword('WrongPass', $hash));
    }

    public function testSuccessfulLogin()
    {
        $result = Auth::attempt($this->testUsername, $this->testPassword);
        
        $this->assertTrue($result['success']);
        $this->assertEquals('Login berhasil', $result['message']);
        $this->assertEquals($this->userId, $result['user']['id']);
        
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->userId, Auth::id());
        $this->assertEquals($this->testUsername, Auth::user()['username']);
    }

    public function testSuccessfulLoginWithEmail()
    {
        $result = Auth::attempt($this->testEmail, $this->testPassword);
        
        $this->assertTrue($result['success']);
        $this->assertEquals('Login berhasil', $result['message']);
    }

    public function testFailedLoginWithWrongPassword()
    {
        $result = Auth::attempt($this->testUsername, 'WrongPassword!');
        
        $this->assertFalse($result['success']);
        $this->assertEquals('Username atau password salah', $result['message']);
        $this->assertFalse(Auth::check());
    }

    public function testFailedLoginWithNonExistentUser()
    {
        $result = Auth::attempt('nonexistent_user_xyz', 'Password123!');
        
        $this->assertFalse($result['success']);
        $this->assertEquals('Username atau password salah', $result['message']);
        $this->assertFalse(Auth::check());
    }

    public function testLogout()
    {
        Auth::attempt($this->testUsername, $this->testPassword);
        $this->assertTrue(Auth::check());
        
        Auth::logout();
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::user());
    }

    public function testRateLimiting()
    {
        for ($i = 0; $i < 5; $i++) {
            $result = Auth::attempt($this->testUsername, 'WrongPassword!');
            $this->assertFalse($result['success']);
        }
        
        // 6th attempt must remain blocked by rate limit even with the correct password
        $result = Auth::attempt($this->testUsername, $this->testPassword);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Terlalu banyak percobaan login', $result['message']);
    }

    public function testPasswordResetTokenLifecycle()
    {
        $token = Auth::generatePasswordResetToken($this->testEmail);
        $this->assertNotEmpty($token);
        
        $user = Auth::verifyPasswordResetToken($token);
        $this->assertNotEmpty($user);
        $this->assertEquals($this->userId, $user['id']);
        
        $invalidUser = Auth::verifyPasswordResetToken('invalid_token_123');
        $this->assertFalse($invalidUser);
        
        $resetSuccess = Auth::resetPassword($token, 'NewPassword123!');
        $this->assertTrue($resetSuccess);
        
        $loginResult = Auth::attempt($this->testUsername, 'NewPassword123!');
        $this->assertTrue($loginResult['success']);
        
        $oldLoginResult = Auth::attempt($this->testUsername, $this->testPassword);
        $this->assertFalse($oldLoginResult['success']);
    }
}
