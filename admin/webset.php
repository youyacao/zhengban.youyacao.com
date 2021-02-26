<?php
include "../api.inc.php";
include "set_ini.php";
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
if(@$_POST['webname'] && @$_POST['webqq']){
	$text="<?php
 \$ini = array(
  'webname'=>'".$_POST['webname']."',
  'webqq'=>'".$_POST['webqq']."',
  );
?>
";
 saveFile("set_ini.php",$text);
	echo '<meta http-equiv="refresh" content="0">';
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>网站设置-一颗优雅草科技授权系统</title>

<?php
include("head.php");
?>
		
	<div id="sidebar-collapse" class="col-sm-3 col-lg-2 sidebar">
		<form role="search">
			<div class="form-group">
				<input type="text" class="form-control" placeholder="Search">
			</div>
		</form>
		<ul class="nav menu">
			<li><a href="index.php"><span class="glyphicon glyphicon-dashboard"></span> 后台首页</a></li>
			<li class="active"><a href="webset.php"><span class="glyphicon glyphicon-th"></span> 网站设置</a></li>
			<li><a href="add.php"><span class="glyphicon glyphicon-info-sign"></span> 新增授权</a></li>
			<li><a href="addsite.php"><span class="glyphicon glyphicon-stats"></span> 添加站点</a></li>
			<li><a href="list.php"><span class="glyphicon glyphicon-list-alt"></span> 授权列表</a></li>
			<li><a href="search.php"><span class="glyphicon glyphicon-pencil"></span> 搜索授权</a></li>
			
			<li class="parent">
				<a data-toggle="collapse" href="#sub-item-1">
					<span class="glyphicon glyphicon-list"> 其他管理 </span><span data-toggle="collapse" href="#sub-item-1" class="icon pull-right"><em class="glyphicon glyphicon-s glyphicon-plus"></em></span> 
				</a>
				<ul class="children collapse" id="sub-item-1">
					<li>
						<a class="" href="downfile.php">
							<span class="glyphicon glyphicon-download"></span> 下载管理
						</a>
					</li>
					<li>
						<a class="" href="pirate.php">
							<span class="glyphicon glyphicon-thumbs-down"></span> 盗版管理
						</a>
					</li>
					<li>
						<a class="" href="update.php">
							<span class="glyphicon glyphicon-question-sign"></span> 检测更新
						</a>
					</li>
				</ul>
			</li>
				
			<li role="presentation" class="divider"></li>
			<li><a href="login.php"><span class="glyphicon glyphicon-user"></span> 退出登录</a></li>
		</ul>
		<div class="attribution"><span>Copyright &copy; 2021  <a href="https://www.youyacao.com" target="_blank">成都市一颗优雅草科技有限公司</a> </span>
</div>
	</div><!--/.sidebar-->
		
	<div class="col-sm-9 col-sm-offset-3 col-lg-10 col-lg-offset-2 main">		
		<div class="row">
			<ol class="breadcrumb">
				<li><a href="#"><span class="glyphicon glyphicon-home"></span></a></li>
				<li class="active">网站设置</li>
			</ol>
		</div><!--/.row-->
		
		<div class="row">
			<div class="col-lg-12">
				<h1 class="page-header"> </h1>
			</div>
		</div><!--/.row-->
									
		<div class="row">
			<div class="col-xs-12 col-md-6 col-lg-3">
				<div class="panel panel-blue panel-widget ">
					<div class="row no-padding">
						<div class="col-sm-3 col-lg-5 widget-left">
							<em class="glyphicon glyphicon-shopping-cart glyphicon-l"></em>
						</div>
						<div class="col-sm-9 col-lg-7 widget-right">
							<div class="large">120</div>
							<div class="text-muted">正版授权</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-xs-12 col-md-6 col-lg-3">
				<div class="panel panel-orange panel-widget">
					<div class="row no-padding">
						<div class="col-sm-3 col-lg-5 widget-left">
							<em class="glyphicon glyphicon-comment glyphicon-l"></em>
						</div>
						<div class="col-sm-9 col-lg-7 widget-right">
							<div class="large">52</div>
							<div class="text-muted">正版站点</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-xs-12 col-md-6 col-lg-3">
				<div class="panel panel-teal panel-widget">
					<div class="row no-padding">
						<div class="col-sm-3 col-lg-5 widget-left">
							<em class="glyphicon glyphicon-user glyphicon-l"></em>
						</div>
						<div class="col-sm-9 col-lg-7 widget-right">
							<div class="large">0</div>
							<div class="text-muted">盗版站点</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-xs-12 col-md-6 col-lg-3">
				<div class="panel panel-red panel-widget">
					<div class="row no-padding">
						<div class="col-sm-3 col-lg-5 widget-left">
							<em class="glyphicon glyphicon-stats glyphicon-l"></em>
						</div>
						<div class="col-sm-9 col-lg-7 widget-right">
							<div class="large">25</div>
							<div class="text-muted">运行时长</div>
						</div>
					</div>
				</div>
			</div>
		</div><!--/.row-->
		
		<div class="row">
			<div class="col-md-12">
				<div class="panel panel-default">
					<div class="panel-heading"><span class="glyphicon glyphicon-cog"></span> 网站设置</div>
					<div class="panel-body">
			
		<?php
				echo'
	<form action="?" method="post" class="am-form">
						<label for="text">网站名字</label>
					 <textarea class="form-control" name="webname">'.$ini['webname'].'</textarea>
						<br>
<label for="text">站长QQ</label>
					 <textarea class="form-control" name="webqq">'.$ini['webqq'].'</textarea>
						<br>
 <input type="submit" name="" value="保存设置" class="btn btn-primary btn-block">
<br>
					</form>
				';
		?>
		<input type="submit" name="" value="保存失败了？点我" class="btn btn-danger btn-block" data-toggle="modal" data-target="#myModal">
</div></div></div></div></div></div></div>
		  
<!-- Modal -->
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">保存失败原因</h4>
      </div>
      <div class="modal-body">
        保存失败的原因如下：<br>本程序作者不大会玩这个调用文件配置，具体原因也不知道！<br>下个版本我会把网站设置写进数据库!期待更新！<br>如需修改网站信息请手动编辑 admin/set_ini.php 文件！<br>如果你有解决办法 欢迎向本程序作者改进！QQ10373458 交流群328029382
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">我明白了</button>
       <a href="http://www.bcb5.com/jq.php" target="_blank" class="btn btn-primary">我有疑问</a>
      </div>
    </div>
  </div>
</div>

</body>

</html>
