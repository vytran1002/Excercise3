<?php

use PHPUnit\Framework\TestCase;

class RegisterTest extends TestCase
{
    private $register;
    private $dbMock;

    protected function setUp(): void
    {
        
        $this->dbMock = $this->createMock(PDO::class);
        $this->register = new Register($this->dbMock);
    }

    public function testRegisterUserSuccess()
    {
        $email = "test@example.com";
        $password = "Password123";
        $name = "Test User";

        
        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('execute')->willReturn(true);
        $stmtMock->method('rowCount')->willReturn(1);

        
        $this->dbMock->method('prepare')->willReturn($stmtMock);
        $this->dbMock->method('lastInsertId')->willReturn('1');

        
        $this->register = $this->getMockBuilder(Register::class)
            ->setConstructorArgs([$this->dbMock])
            ->onlyMethods(['userExists', 'validateEmail'])
            ->getMock();
        $this->register->method('userExists')->willReturn(false);
        $this->register->method('validateEmail')->willReturn(true);

        $result = $this->register->registerUser($email, $password, $name);

        $this->assertTrue($result, "User registration should succeed");
    }

    public function testRegisterUserInvalidEmail()
    {
        $email = "invalid-email";
        $password = "Password123";
        $name = "Test User";

      
        $this->register = $this->getMockBuilder(Register::class)
            ->setConstructorArgs([$this->dbMock])
            ->onlyMethods(['validateEmail'])
            ->getMock();
        $this->register->method('validateEmail')->willReturn(false);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid email format");
        $this->register->registerUser($email, $password, $name);
    }

    public function testRegisterUserAlreadyExists()
    {
        $email = "test@example.com";
        $password = "Password123";
        $name = "Test User";

      
        $this->register = $this->getMockBuilder(Register::class)
            ->setConstructorArgs([$this->dbMock])
            ->onlyMethods(['userExists', 'validateEmail'])
            ->getMock();
        $this->register->method('userExists')->willReturn(true);
        $this->register->method('validateEmail')->willReturn(true);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("User already exists");
        $this->register->registerUser($email, $password, $name);
    }

    public function testValidateEmailValid()
    {
        $email = "test@example.com";
        $result = $this->register->validateEmail($email);
        $this->assertTrue($result, "Valid email should return true");
    }

    public function testValidateEmailInvalid()
    {
        $email = "invalid-email";
        $result = $this->register->validateEmail($email);
        $this->assertFalse($result, "Invalid email should return false");
    }

    public function testUserExistsTrue()
    {
        $email = "test@example.com";

        
        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetch')->willReturn(['email' => $email]);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $result = $this->register->userExists($email);
        $this->assertTrue($result, "User should exist");
    }

    public function testUserExistsFalse()
    {
        $email = "nonexistent@example.com";

       
        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetch')->willReturn(false);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $result = $this->register->userExists($email);
        $this->assertFalse($result, "User should not exist");
    }
}


class Register
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function registerUser($email, $password, $name)
    {
        if (!$this->validateEmail($email)) {
            throw new InvalidArgumentException("Invalid email format");
        }
        if ($this->userExists($email)) {
            throw new Exception("User already exists");
        }
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO customers (email, password, name) VALUES (?, ?, ?)");
        return $stmt->execute([$email, $hashedPassword, $name]);
    }

    public function validateEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function userExists($email)
    {
        $stmt = $this->db->prepare("SELECT email FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() !== false;
    }
}
?>