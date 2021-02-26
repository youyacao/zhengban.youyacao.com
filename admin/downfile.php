<?php
include("../api.inc.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>下载管理-一颗优雅草科技授权系统</title>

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
			<li><a href="webset.php"><span class="glyphicon glyphicon-th"></span> 网站设置</a></li>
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
				<li class="active">下载管理</li>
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
				
		<?php
if($udata['per_sq']==0) {
	showmsg('您的账号没有权限使用此功能',3);
	exit;
}
if(isset($_GET['qq'])) {
$qq=daddslashes($_GET['qq']);
$row=$DB->get_row("SELECT * FROM auth_site WHERE uid='{$qq}' limit 1");
if($row=='')exit("<script language='javascript'>alert('授权平台不存在该QQ！');history.go(-1);</script>");
if($row['active']==0)exit("<script language='javascript'>alert('此QQ的授权已被封禁！');history.go(-1);</script>");
$authcode=$row['authcode'];
$sign=$row['sign'];
?>
		<div class="row">
			<div class="col-lg-12">
				<div class="panel panel-primary">
					<div class="panel-heading"><span class="glyphicon glyphicon-question-sign"><span> 下载管理</div>
					  <ul class="list-group">
            <li class="list-group-item"><span class="glyphicon glyphicon-stats"></span> <b>授权ＱＱ：</b> <?=$qq?>&nbsp;<a href="tencent://message/?uin=<?=$qq?>&amp;Site=授权平台&amp;Menu=yes"><img src="http://wpa.qq.com/pa?p=1:<?=$qq?>:1" border=0></a></li>
            <li class="list-group-item"><span class="glyphicon glyphicon-time"></span> <b>授权代码：</b> <?=$authcode?></li>
            <li class="list-group-item"><span class="glyphicon glyphicon-tint"></span> <b>特征代码：</b> <?=$sign?></li>
            <li class="list-group-item"><span class="glyphicon glyphicon-list"></span> <b>下载类型：</b> 
              <a href="download.php?my=installer&authcode=<?=$authcode?>&sign=<?=$sign?>&r=<?=time()?>" class="btn btn-xs btn-success">完整安装包</a>&nbsp;
              <a href="download.php?my=updater&authcode=<?=$authcode?>&sign=<?=$sign?>&r=<?=time()?>" class="btn btn-xs btn-primary">更新包</a>
            </li>
          </ul>
		  <div class="panel-footer">
          <span class="glyphicon glyphicon-info-sign"></span> 新购用户请下载完整安装包！
        </div>
      </div>
<?php }else{?>
      <div class="panel panel-primary">
        <div class="panel-heading"><span class="glyphicon glyphicon-question-sign"><span> 搜索授权</div>
        <div class="panel-body">
          <form action="./downfile.php" method="GET" class="form-horizontal" role="form">
            <div class="input-group">
              <span class="input-group-addon">ＱＱ</span>
              <input type="text" name="qq" value="<?=@$_GET['qq']?>" class="form-control" placeholder="购买授权的QQ" autocomplete="off" autofocus="autofocus" required/>
            </div><br/>
            <div class="form-group">
              <div class="col-sm-12"><input type="submit" value="获取下载地址" class="btn btn-primary form-control"/></div>
            </div>
          </form>
        </div>
      </div>
<?php }?>

    </div>
  </div>
			</div><!-- /.col-->
		</div><!-- /.row -->
		
	</div><!--/.main-->


</body>

</html>
