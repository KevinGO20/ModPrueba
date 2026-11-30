<?php
class Periodo implements JsonSerializable
{
   public $n_idcal, $n_codref, $c_codfac, $n_codper, $n_codper_aplica, $c_codact, $v_actividad, $v_observacion, $d_fecini, $d_fecfin, $n_semana_ini, $n_semana_fin, $c_estado, $d_fecreg, $d_fecact;
   protected $dataReplica, $dataSiga, $dataUSiga;

   public function __construct()
   {
      $this->dataReplica = new fwoData("conectReplica");
      $this->dataSiga = new fwoData("conectSiga");
      $this->dataUSiga = new fwoData("conectUsiga");
   }


   // n_codref
   public function getCodref()
   {
      return $this->n_codref;
   }
   public function setCodref($codref)
   {
      $this->n_codref = $codref;
   }

   // c_codfac
   public function getCodfac()
   {
      return $this->c_codfac;
   }
   public function setCodfac($codfac)
   {
      $this->c_codfac = $codfac;
   }

   // n_codper
   public function getCodper()
   {
      return $this->n_codper;
   }
   public function setCodper($codper)
   {
      $this->n_codper = $codper;
   }

   // n_codper_aplica
   public function getCodperAplica()
   {
      return $this->n_codper_aplica;
   }
   public function setCodperAplica($codper_aplica)
   {
      $this->n_codper_aplica = $codper_aplica;
   }

   // c_codact
   public function getCodact()
   {
      return $this->c_codact;
   }
   public function setCodact($codact)
   {
      $this->c_codact = $codact;
   }

   // v_actividad
   public function getActividad()
   {
      return $this->v_actividad;
   }
   public function setActividad($actividad)
   {
      $this->v_actividad = $actividad;
   }

   // v_observacion
   public function getObservacion()
   {
      return $this->v_observacion;
   }
   public function setObservacion($observacion)
   {
      $this->v_observacion = $observacion;
   }

   // d_fecini
   public function getFecini()
   {
      return $this->d_fecini;
   }
   public function setFecini($fecini)
   {
      $this->d_fecini = $fecini;
   }

   // d_fecfin
   public function getFecfin()
   {
      return $this->d_fecfin;
   }
   public function setFecfin($fecfin)
   {
      $this->d_fecfin = $fecfin;
   }

   // n_semana_ini
   public function getSemanaIni()
   {
      return $this->n_semana_ini;
   }
   public function setSemanaIni($semana_uni)
   {
      $this->n_semana_ini = $semana_uni;
   }

   // n_semana_fin
   public function getSemanaFin()
   {
      return $this->n_semana_fin;
   }
   public function setSemanaFin($semana_fin)
   {
      $this->n_semana_fin = $semana_fin;
   }

   // c_estado
   public function getEstado()
   {
      return $this->c_estado;
   }
   public function setEstado($estado)
   {
      $this->c_estado = $estado;
   }

   // d_fecreg
   public function getFecreg()
   {
      return $this->d_fecreg;
   }
   public function setFecreg($fecreg)
   {
      $this->d_fecreg = $fecreg;
   }

   // d_fecact
   public function getFecact()
   {
      return $this->d_fecact;
   }
   public function setFecact($fecact)
   {
      $this->d_fecact = $fecact;
   }


   public function jsonSerialize()
   {
      $columns = get_object_vars($this);
      unset($columns['table'], $columns['dataReplica'], $columns['dataSiga'], $columns['dataUSiga'], $columns['dataDbacd']);
      return $columns;

   }
}
