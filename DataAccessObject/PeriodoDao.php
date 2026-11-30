<?php
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/interfaces/IPeriodo.php";
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/Models/Periodo.php";

class PeriodoDao extends Periodo implements IPeriodo
{

    public function getPeriodo($codfac)
    {
        $periodos = [];

        $query = "SELECT DISTINCT N_CODPER FROM OPERACA.SGTM_CALENDARIO WHERE N_CODPER > 20152 AND C_CODFAC='$codfac'
                	ORDER BY N_CODPER DESC";

        foreach ($this->dataUSiga->fetchResult($query) as $row) {
            $periodo = new Periodo();
            $periodo->setCodper($row['N_CODPER']);

            array_push($periodos, $periodo);
        }
        return $periodos;
    }

}
