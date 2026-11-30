<?php
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/Models/Permisos.php";
class PermisosDao extends Permisos
{
    private $dataReplica, $dataSiga, $dataUSiga,$dataAlu_Can,$dataSga;
    private $table;
    private $codmod;

    public function __construct()
    {
        $this->codmod = 'MA01';
        $this->table = 'usiga.sgtm_permisos';
        $this->dataReplica = new fwoData("conectReplica");
        $this->dataSiga = new fwoData("conectSiga");
        $this->dataUSiga = new fwoData("conectUsiga");
    
    }

    public function getPermisoByEvento($evento)
    {
        $evento = empty($evento) ? 'main' : $evento;

        $query = "SELECT eve.v_evento as permiso, eve.v_codmod as sistema, per.v_coduser as coduser
            FROM usiga.sgtm_eventos eve 
            JOIN usiga.sgtm_permiso per ON eve.v_codmod=per.v_codmod AND eve.n_codeve=per.n_codeve
            WHERE eve.v_codmod='" . $this->codmod . "' AND per.v_coduser='" . $_SESSION["SIGA_USER_ID"] . "' AND per.c_estado=1 AND eve.v_evento='" . $evento . "' ";

        return $this->crear($this->dataUSiga->fetchCell($query));
    }

    public function getPermisosByUsuario()
    {
        $listado = [];
        $query = "SELECT eve.v_evento as permiso, eve.v_codmod as sistema, per.v_coduser as coduser
            FROM usiga.sgtm_eventos eve 
            JOIN usiga.sgtm_permiso per ON eve.v_codmod=per.v_codmod AND eve.n_codeve=per.n_codeve
            WHERE eve.v_codmod='" . $this->codmod . "' AND per.v_coduser='" . $_SESSION["SIGA_USER_ID"] . "' AND per.c_estado=1 ";

        foreach ($this->dataUSiga->fetchResult($query) as $row) {
            array_push($listado, $this->crear($row));
        }
        return $listado;
    }

    public function crear($data)
    {
        return new Permisos(
            $data['PERMISO'],
            $data['SISTEMA'],
            $data['CODUSER']
        );
    }
}