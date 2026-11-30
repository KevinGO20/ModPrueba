<?php
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/interfaces/IFacultad.php";
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/Models/Facultad.php";

class FacultadDao extends Facultad implements IFacultad
{

   public function getFacultades()
   {
      $facultades = [];

      $query = "SELECT C_CODFAC, V_NOMFAC, V_CODDEP 
         FROM oinstitucional.sgtm_facultad";

      foreach ($this->dataUSiga->fetchResult($query) as $row) {
         $facultad = new Facultad();
         $facultad->setCodfac($row['C_CODFAC']);
         $facultad->setNomfac($row['V_NOMFAC']);
         $facultad->setCoddep($row['V_CODDEP']);
         array_push($facultades, $facultad);
      }
      return $facultades;
   }

   public function getAbreviatura($codfac)
   {
      $query = "select v_coddep from oinstitucional.sgtm_facultad where c_codfac='" . $codfac . "'";
      return $this->dataUSiga->fetchCell($query);
   }
}