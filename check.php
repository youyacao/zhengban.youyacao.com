<?php
include("api.inc.php");
define("VERSION",1001);//最新版本号
$url=daddslashes($_GET['url']);
$authcode=daddslashes($_GET['authcode']);
$content="您的网站未授权！购买正版请联系QQ：422108995 官网：www.youyacao.com";//未授权显示内容
$allowupdate=$conf['update'];
$uplog='
此处显示更新记录。<br/>
';


if(!$_GET['ver'] && ($url=='localhost' || $url=='127.0.0.1'))exit();


if($_GET['ver']) {

	$param=base64_encode(authcode($_GET['ver']."\t".$url."\t".$authcode."\t".(time()+600),'ENCODE','daigua!!1'));
	$download=$siteurl.'download.php?update=true&param='.$param.'&rand='.rand(100000,999999);

	if($allowupdate==1) {
		if($_GET['ver']>=VERSION) {
			$code=0;
			$msg='<font color="green">您使用的已是最新版本！</font><br/>购买的当前版本：蜻蜓系统V3.5 (Build '.VERSION.')';
		} else {
			$code=1;
			$msg='<font color="red">发现新版本！</font> 最新版本：蜻蜓S系统v2.0|蜻蜓Q系统v1.0|蜻蜓G原生系列系统v1.0| (Build '.VERSION.')';
		}
	} else {
		$code=0;
		$msg='<font color="blue">更新服务器正在维护，请稍后访问！</font>';
	}
}

if(checkauth($url,$authcode)) {
	if($_GET['ver'])
		$result=array('code'=>$code,'msg'=>$msg,'uplog'=>$uplog,'file'=>$download);
	else
		$result=array('code'=>'1','authcode'=>$authcode);
} else {
	$result=array('code'=>'-1','msg'=>$content);
}

echo json_encode($result);
$DB->close();
?>