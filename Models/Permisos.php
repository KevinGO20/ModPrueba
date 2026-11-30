<?php
class Permisos
{
    private $permiso, $sistema, $coduser;

    // Constructor
    public function __construct($permiso, $sistema, $coduser)
    {
        $this->permiso = $permiso;
        $this->sistema = $sistema;
        $this->coduser = $coduser;
    }

    // Métodos Getter

    public function getPermiso()
    {
        return $this->permiso;
    }

    public function getSistema()
    {
        return $this->sistema;
    }

    public function getCoduser()
    {
        return $this->coduser;
    }

    // Métodos Setter

    public function setPermiso($permiso)
    {
        $this->permiso = $permiso;
    }

    public function setSistema($sistema)
    {
        $this->sistema = $sistema;
    }

    public function setCoduser($coduser)
    {
        $this->coduser = $coduser;
    }
}