<?php
require_once __DIR__ . '/../config/database.php';
class Cliente {
    private $db;
    public function __construct() {
        $this->db = Database::getInstance();
        $this->crearColumnaSexoSiNoExiste();
    }

    private function crearColumnaSexoSiNoExiste() {
        try {
            $check = @$this->db->query("SHOW COLUMNS FROM clientes LIKE 'sexo'");
            if ($check && $check->num_rows === 0) {
                @$this->db->query("ALTER TABLE clientes ADD COLUMN sexo ENUM('M', 'F', 'O') DEFAULT 'O' AFTER nombre");
            }
        } catch (Exception $e) {
            error_log("Cliente: Error verificando columna sexo: " . $e->getMessage());
        }
    }

    public function getAll($search='') {
        if (!empty($search)) {
            $like = '%' . $search . '%';
            $s = $this->db->prepare(
                "SELECT c.* FROM clientes c WHERE c.nombre LIKE ? OR c.nit LIKE ? OR c.telefono LIKE ? OR c.email LIKE ? ORDER BY c.nombre"
            );
            $s->bind_param("ssss", $like, $like, $like, $like);
            $s->execute();
            $r = $s->get_result();
        } else {
            $r = $this->db->query("SELECT c.* FROM clientes c ORDER BY c.nombre");
        }
        $a = []; while($row = $r->fetch_assoc()) $a[] = $row; return $a;
    }
    public function getById($id) {
        $s=$this->db->prepare("SELECT * FROM clientes WHERE id=?");
        $s->bind_param("i",$id);$s->execute();return $s->get_result()->fetch_assoc();
    }
    public function create($n,$nit='',$t='',$e='',$d='',$sexo='O') {
        // Insertar nit sólo si la columna existe en la tabla clientes
        $conn = $this->db->getConnection();
        $check = $conn->query("SHOW COLUMNS FROM clientes LIKE 'nit'");
        if ($check && $check->num_rows > 0) {
            $s = $this->db->prepare("INSERT INTO clientes(nombre,sexo,telefono,email,direccion,nit)VALUES(?,?,?,?,?,?)");
            $s->bind_param("ssssss", $n, $sexo, $t, $e, $d, $nit);
            return $s->execute();
        }
        $s = $this->db->prepare("INSERT INTO clientes(nombre,sexo,telefono,email,direccion)VALUES(?,?,?,?,?)");
        $s->bind_param("sssss", $n, $sexo, $t, $e, $d);
        return $s->execute();
    }
    public function update($id,$n,$nit='',$t='',$e='',$d='',$sexo='O') {
        $conn = $this->db->getConnection();
        $check = $conn->query("SHOW COLUMNS FROM clientes LIKE 'nit'");
        if ($check && $check->num_rows > 0) {
            $s = $this->db->prepare("UPDATE clientes SET nombre=?,sexo=?,telefono=?,email=?,direccion=?,nit=? WHERE id=?");
            $s->bind_param("ssssssi", $n, $sexo, $t, $e, $d, $nit, $id);
            return $s->execute();
        }
        $s = $this->db->prepare("UPDATE clientes SET nombre=?,sexo=?,telefono=?,email=?,direccion=? WHERE id=?");
        $s->bind_param("sssssi", $n, $sexo, $t, $e, $d, $id);
        return $s->execute();
    }
    public function delete($id) {
        $s=$this->db->prepare("DELETE FROM clientes WHERE id=?");
        $s->bind_param("i",$id);return $s->execute();
    }
    public function countAll() {
        return $this->db->query("SELECT COUNT(*) as t FROM clientes")->fetch_assoc()['t'];
    }
}
?>
