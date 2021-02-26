<?php
$url=isset($_GET['url'])?$_GET['url']:'http://www.0516city.com/';
echo "<meta http-equiv='Content-Type' content='text/html; charset=utf-8'/>
页面跳转中...
<script language='javascript'>window.location.href='".$url."';</script>";
