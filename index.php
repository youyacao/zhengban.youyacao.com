<?php
include("admin/set_ini.php");

?>
<!DOCTYPE html>
<html lang="zh-cn">
  <head>
    <meta http-equiv="X-UA-Compatible" content="IE=Edge">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Merlin HTML/CSS template">
    <meta name="author" content="Hasan Alibegic">
    <link rel="shortcut icon" href="assets/ico/favicon.ico">
     <title>正版查询-<?php echo $ini['webname']?></title>

    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
	<link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animate.min.css">
	
	<link rel="stylesheet" href="/css/font-awesome.min.css">
    <!--[if lt IE 9]>
    <script src="assets/js/html5shiv.js"></script>
    <script src="assets/js/respond.min.js"></script>
    <![endif]-->
  </head>
  <body>
  
      
    <section id="home" class="page">
      <div class="container">
        <div class="content cover text-center">
          <div class="row">
            <div class="col-lg-12">
              <h1 class="animated hiding" data-animation="fadeInDown" data-delay="300" >优雅草·正版查询验证系统官网</h1>
			   <a class="btn btn-danger" data-animation="fadeIn" data-delay="900" href="https://bbs.youyacao.com/thread-4923-1-1.html">产品大全</a>
			  			  <a class="btn btn-danger" data-animation="fadeIn" data-delay="900" href="https://bbs.youyacao.com/thread-4932-1-1.html">购买服务</a>
						  		  			  <a class="btn btn-danger" data-animation="fadeIn" data-delay="900" href="https://bbs.youyacao.com/thread-4932-1-1.html">购买授权</a>
              <a class="btn btn-info" data-animation="fadeIn" data-delay="900" href="/">正版查询</a>
			  <a class="btn btn-danger" data-animation="fadeIn" data-delay="900" href="http://wpa.qq.com/msgrd?V=3&uin=2853810243&Site=%E6%9D%BE%E9%BC%A0%E5%AE%98%E7%BD%91&Menu=yes&from=zhengban">联系企业QQ</a>
            </div>
          </div>
        </div>
      </div>
    </section>
    <div id="navbar-top">
      <nav class="navbar navbar-default navbar-static" role="navigation">
        <div class="container">
          <div class="navbar-header">
            <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
              <span class="sr-only">Toggle navigation</span>
              <span class="icon-bar"></span>
              <span class="icon-bar"></span>
              <span class="icon-bar"></span>
            </button>
            <a class="navbar-brand nav-external" href="#home">【成都市一颗优雅草科技】授权查询中心</a>
          </div>
          <div class="collapse navbar-collapse">
            <ul class="nav navbar-nav navbar-right">
              <li class="active">
                <a href="/">首页</a>
              </li>
              <li>
                <a href="/">正版查询</a>
              </li>
              <li>
                <a href="http://wpa.qq.com/msgrd?V=3&uin=2853810243&Site=%E6%9D%BE%E9%BC%A0%E5%AE%98%E7%BD%91&Menu=yes&from=zhengban">联系我们</a>
              </li>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  <section id="services" class="page">
      <div class="container">
        <div class="content text-center">
          <div class="heading">
            <h2>输入域名/授权QQ查询</h2>
            <div class="border"></div>
          </div>  
	 
	  <div class="col-sm-12 col-md-8 col-lg-6 center-block service animated hiding" style="float: none;" data-animation="fadeInUp" data-delay="300">
              <p>
	 <form action="?" class="form-sign" method="get" name="auth" onSubmit="return checkURL();">
	 (QQ号直接输入，域名不要带http://)
	 <br>
	 获得合法运营权/获得技术支持/获得更多品牌推广
	 <input type="text" class="form-control" name="url" value="" placeholder="请输入您要查询的授权域名或者QQ号" ><br>
	 <input type="submit" class="btn btn-primary btn-block" name="submit" value="点击查询"><br/>
	 <br/>

<?php
$mod='blank';
include("api.inc.php");

if($url=$_GET['url']) {
	echo '<label>查询域名/QQ号：</label>'.$url.'<br>';
	$info = checkauth2($url);
	$arr = [
	        '0' => '松鼠专业版',
	        '1' => '松鼠旗舰版',
	        '2' => '松鼠服务版',
	        '3' => '松鼠S旗舰版',
	        '4' => '松鼠S专业版',
	        '5' => '松鼠S服务版',
	        '6' => '松鼠F旗舰版',
	        '7' => '松鼠F专业版',
	        '8' => '松鼠F服务版',
	        '9' => '松鼠Q旗舰版',
	        '10' => '松鼠Q专业版',
	        '11' => '松鼠Q服务版',
	        '12' => '松鼠G旗舰版',
	        '13' => '松鼠G专业版',
	        '14' => '松鼠G服务版'
	    ];
	$version = $arr[$info['version']] ?? '';
	if($info) {
		echo '<div class="alert alert-success"><img src="static/ico_success.png">查询结果：官方正版</br> <span style="color: #ff0000;">'.$version.'</span>授权！, <span style="color: #438bca;">授权时间：'.$info['date'].' </span></br>该用户购买了优雅草的正版产品系统比并享有技术支持，系统完整无漏洞可放心使用！</div>';
	}else{
		echo '<div class="alert alert-danger"><img src="static/ico_tip.png">查询结果：该域名/QQ号未授权！</br>非常危险，使用或者访问未经授权的系统不仅会有极大的安全隐患且运营主体单位会承担相应的知识产权版权纠纷带来的法律后果</div>';
	}
}
$DB->close();
?></p>


	 
            </div>
          </div>
        </div>
      </div>
    </section>   
    <section id="contact" class="page">
      <div class="container">
        <div class="content cover text-center">
          <div class="heading">
            <h2>联系方式</h2>
            <div class="border"></div>
            <p>你可以通过以下方式联系我们.为什么需要获得商业授权？</p>
			<p>商业授权用户

由优雅草网络商业授权中心颁发的系统商业运营授权许可证，经过认证后您将拥有商业授权用户身份，并且享有使用系统进行商业运营的合法权利。</p>

<p>


非商业授权用户

使用系统(免费版)的用户，仅供从事学习研究之用，不具备商业运作的合法性，仅供个人使用；如果未获取优雅草网络官方授权而从事商业行为，成都市一颗优雅草科技保留对其使用系统停止升级、 关闭、甚至对其商业运作行为媒体曝光和追究法律责任的起诉权利。</p>
			
          </div>
          <div class="row">
            <div class="col-lg-4 animated hiding" data-animation="fadeInRight" data-delay="600">
              <i class="fa fa-wechat fa-3x"></i>
              <a href="#">央千澈</a>
            </div>
            <div class="col-lg-4 animated hiding" data-animation="fadeInDown" data-delay="300">
              <i class="fa fa-qq fa-3x"></i>
              <a href="http://wpa.qq.com/msgrd?V=3&uin=2853810243&Site=%E6%9D%BE%E9%BC%A0%E5%AE%98%E7%BD%91&Menu=yes&from=zhengban">企业Q2853810243</a>
            </div>
            <div class="col-lg-4 animated hiding" data-animation="fadeInLeft" data-delay="600">
              <i class="fa fa-envelope fa-3x"></i>
              <a href="#">yangqianche@foxmail.com</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <footer id="footer">
      <div class="container">
        <div class="row">
          <div class="col-lg-12 animated hiding" data-animation="fadeInUp">
            <p class="copyright"> 
			Copyright 2021  <a href="https://zhengban.youyacao.com/" title="一颗优雅草科技授权查询" target="_blank">成都市一颗优雅草科技有限公司</a> -系统正版授权查询验证
        </br>授权查询唯一网址 zhengban.youyacao.com 
		</br>
		合法购买优雅草授+技术支持服务
		
		具备使用系统商业运行合法性避免了法律纠纷，安全地使用系统，而无后顾之忧提高了用户商业信誉度，很容易积累自身品牌价值，与用户口碑。	</br>企业Q:2853810243
            </p>
          </div>
        </div>
      </div>
    </footer>
    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/isotope.pkgd.min.js"></script>
    <script src="assets/js/imagesloaded.min.js"></script>
    <script src="assets/js/jquery.scrollTo.min.js"></script>
    <script src="assets/js/jquery.nav.min.js"></script>
    <script src="assets/js/jquery.appear.min.js"></script>
    <script src="assets/js/twitterFetcher.min.js"></script>
    <script src="assets/js/script.js"></script>


<script>
var _hmt = _hmt || [];
(function() {
  var hm = document.createElement("script");
  hm.src = "https://hm.baidu.com/hm.js?0e0cce8058798dec847fde09c3b2d57e";
  var s = document.getElementsByTagName("script")[0]; 
  s.parentNode.insertBefore(hm, s);
})();
</script>


  </body>
</html>