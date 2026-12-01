<?php

require_once '../admin/system/main.php';

 

//check for post variable
if(isset($_POST['username']) && !empty($_POST['username']) && !empty($_POST['password']) && isset($_POST['password'])){
    $username=mysqli_real_escape_string($con, trim($_POST['username']));
    $passwordHash=sha1($_POST['password']);
    $passwordEsc=mysqli_real_escape_string($con, $passwordHash);
    $q="SELECT username , password FROM r_control WHERE username='$username' AND password='$passwordEsc' LIMIT 1";
    $r=mysqli_query($con,$q);
    $isUserExist=mysqli_num_rows($r);
    if($isUserExist==1){
        //update user logged in time
        $cookiesToken = !empty($_COOKIE['adminLogin']) ? mysqli_real_escape_string($con, $_COOKIE['adminLogin']) : '';
        $currentTime=date('Y/m/d h:i:s', time());
        $updateQ="UPDATE r_control SET lastLogin='$currentTime', cookiesToken='$cookiesToken' WHERE username='$username' AND password='$passwordEsc' LIMIT 1";
        mysqli_query($con,$updateQ);
        $_SESSION['username']=$username;
        $_SESSION['password']=$passwordHash;
        $json=array('status'=>true,'message'=>'logged in' ,'dialogMsg'=>'Welcome admin please wait for dashboard','redirect'=>base_url.'admin');
    }else{
        $json=array('status'=>false,'message'=>'Invalid username or password');
    }
    
}else{
    $json=array('status'=>false,'message'=>'Unauthorise fields are required');
}
echo json_encode($json);


    
