<?php
class Facultad implements JsonSerializable
{
   public $c_codfac, $v_nomfac, $v_coddep;
   protected $dataReplica, $dataSiga, $dataUSiga;

   public function __construct()
   {
      $this->dataReplica = new fwoData("conectReplica");
      $this->dataSiga = new fwoData("conectSiga"); 
      $this->dataUSiga = new fwoData("conectUsiga");
   }

   public function getCodfac()
   {
      return $this->c_codfac;
   }

   public function setCodfac($codfac)
   {
      $this->c_codfac = $codfac;
   }

   public function getNomfac()
   {
      return $this->v_nomfac;
   }

   public function setNomfac($nomfac)
   {
      $this->v_nomfac = $nomfac;
   }

   public function getCoddep()
   {
      return $this->v_coddep;
   }

   public function setCoddep($coddep)
   {
      $this->v_coddep = $coddep;
   }

   public function jsonSerialize()
   {
      $columns = get_object_vars($this);
      unset($columns['table'], $columns['dataReplica'], $columns['dataSiga'], $columns['dataUSiga'], $columns['dataDbacd']);
      return $columns;
   }
}