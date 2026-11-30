<?php
class Grupo implements JsonSerializable
{
   public $n_codgru, $c_descri, $f_horini, $f_horfin,$f_horini_desc, $f_horfin_desc, $c_flgact, $n_numres,$n_numres_desc, $can_por_matricularse, $can_matriculados,$can_total;
   protected $dataReplica, $dataSiga, $dataUSiga;

   public function __construct()
   {
      $this->dataReplica = new fwoData("conectReplica");
      $this->dataSiga = new fwoData("conectSiga");
      $this->dataUSiga = new fwoData("conectUsiga");
   }

   public function getCodGru(){
      return $this->n_codgru;
   }
   public function setCodGru($codgru){
      $this->n_codgru = $codgru;
   }

   public function getDescri(){
      return $this->c_descri;
   }
   public function setDescri($descri){
      $this->c_descri = $descri;
   }

   public function getHorIni(){
      return $this->f_horini;
   }
   public function setHorIni($horini){
      $this->f_horini = $horini;
   }

   public function getHorFin(){
      return $this->f_horfin;
   }
   public function setHorFin($horfin){
      $this->f_horfin = $horfin;
   }

   public function getHorIniDesc(){
      return $this->f_horini_desc;
   }
   public function setHorIniDesc($horini_desc){
      $this->f_horini_desc = $horini_desc;
   }

   public function getHorFinDesc(){
      return $this->f_horfin_desc;
   }
   public function setHorFinDesc($horfin_desc){
      $this->f_horfin_desc = $horfin_desc;
   }

   public function getFlgAct(){
      return $this->c_flgact;
   }
   public function setFlgAct($flgact){
      $this->c_flgact = $flgact;
   }

   public function getNumRes(){
      return $this->n_numres;
   }
   public function setNumRes($numres){
      $this->n_numres = $numres;
   }

   public function getNumRes_Desc(){
      return $this->n_numres_desc;
   }
   public function setNumRes_Desc($numres_desc){
      $this->n_numres_desc = $numres_desc;
   }
   public function getCanMatriculados(){
      return $this->can_matriculados;
   }
   public function setCanMatriculados($can_matriculados){
      $this->can_matriculados = $can_matriculados;
   }

   public function getCanPorMatricularse(){
      return $this->can_por_matricularse;
   }
   public function setCanPorMatricularse($can_por_matricularse){
      $this->can_por_matricularse = $can_por_matricularse;
   }
   public function getTotal(){
      return $this->can_total;
   }
   public function setTotal($can_total){
      $this->can_total = $can_total;
   }

   public function jsonSerialize()
   {
      $columns = get_object_vars($this);
      unset($columns['table'], $columns['dataReplica'], $columns['dataSiga'], $columns['dataUSiga'], $columns['dataDbacd']);
      return $columns;
   }
}