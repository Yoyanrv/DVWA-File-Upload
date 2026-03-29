<?php

if( isset( $_POST[ 'Upload' ] ) ) {
    // 1. Verificar Token Anti-CSRF (DVWA específico)
    checkToken( $_REQUEST[ 'user_token' ], $_SESSION[ 'session_token' ], 'index.php' );

    // Configuración
    $target_path  = DVWA_WEB_PAGE_TO_ROOT . "hackable/uploads/";
    $uploaded_name = $_FILES[ 'uploaded' ][ 'name' ];
    $uploaded_ext  = substr( $uploaded_name, strrpos( $uploaded_name, '.' ) + 1);
    $uploaded_size = $_FILES[ 'uploaded' ][ 'size' ];
    $uploaded_tmp  = $_FILES[ 'uploaded' ][ 'tmp_name' ];

    // 2. Definir nombre final aleatorio para evitar ejecuciones directas
    $temp_file = md5( uniqid() . $uploaded_name ) . '.' . $uploaded_ext;
    $target_file = $target_path . $temp_file;

    // 3. Validaciones estrictas
    if( ( strtolower( $uploaded_ext ) == "jpg" || strtolower( $uploaded_ext ) == "jpeg" || strtolower( $uploaded_ext ) == "png" ) &&
        ( $uploaded_size < 100000 ) &&
        getimagesize( $uploaded_tmp ) ) {

        // 4. Re-procesado de la imagen para eliminar código malicioso oculto
        if( strtolower( $uploaded_ext ) == "jpg" || strtolower( $uploaded_ext ) == "jpeg" ) {
            $img = imagecreatefromjpeg( $uploaded_tmp );
            imagejpeg( $img, $uploaded_tmp, 100); 
        } else {
            $img = imagecreatefrompng( $uploaded_tmp );
            imagepng( $img, $uploaded_tmp, 9);
        }
        imagedestroy( $img );

        // 5. Mover el archivo final
        if( move_uploaded_file( $uploaded_tmp, $target_file ) ) {
            $html .= "<pre>{$target_file} subido con éxito.</pre>";
        } else {
            $html .= '<pre>Error al subir la imagen.</pre>';
        }
    } else {
        $html .= '<pre>Archivo no válido. Solo se aceptan JPG/PNG menores a 100kb.</pre>';
    }
}

?>
