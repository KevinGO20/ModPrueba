<?php
require $_SERVER['DOCUMENT_ROOT'] . "/siga/cuGrupoMatricula/DataAccessObject/PermisosDao.php";
Class PermisosMiddleware{

    public function can($evento){
        $permisosDao = new PermisosDao();
        $permiso = $permisosDao->getPermisoByEvento($evento);

        if(empty($permiso->getPermiso()) || is_null($permiso->getPermiso())){
            $errors[] = ['message' => 'No tienes permisos para realizar la acción', 'css' => 'danger'];
            http_response_code(422);
            echo json_encode($errors);
            exit;
        }
    }

    public function canView($evento){
        $permisosDao = new PermisosDao();
        $permiso = $permisosDao->getPermisoByEvento($evento);
        return !(empty($permiso->getPermiso()) || is_null($permiso->getPermiso()));
    }
}
?>