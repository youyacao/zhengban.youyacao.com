<?php
include("../api.inc.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>增加站点-不错吧授权系统</title>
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
			<li class="active"><a href="addsite.php"><span class="glyphicon glyphicon-stats"></span> 添加站点</a></li>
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
		<?php
if($udata['per_sq']==0) {
	showmsg('您的账号没有权限使用此功能',3);
	exit;
}
if(isset($_POST['qq']) && isset($_POST['url'])){
$qq=daddslashes($_POST['qq']);
$version=daddslashes($_POST['version']);
$url=daddslashes($_POST['url']);
$row=$DB->get_row("SELECT * FROM auth_site WHERE uid='{$qq}' limit 1");
if($row=='')exit("<script language='javascript'>alert('授权平台不存在该QQ！');history.go(-1);</script>");
if($row['active']==0)exit("<script language='javascript'>alert('此QQ的授权已被封禁！');history.go(-1);</script>");
$url_arr=explode(',',$url);
$re='';
foreach($url_arr as $val) {
	$row1=$DB->get_row("SELECT * FROM auth_site WHERE url='{$val}' limit 1");
	if($row1!='')continue;
	$sql="insert into `auth_site` (`uid`,`url`,`version`,`date`,`authcode`,`active`,`sign`) values ('".$qq."','".trim($val)."','".$version."','".$date."','".$row['authcode']."','1','".$row['sign']."')";
	$DB->query($sql);
	$re.=$val.',';
}
if($re){
$city=get_ip_city($clientip);
$DB->query("insert into `auth_log` (`uid`,`type`,`date`,`city`,`data`) values ('".$user."','添加站点','".$date."','".$city."','".$qq."|".$re."')");
exit("<script language='javascript'>alert('{$re}添加成功！');history.go(-1);</script>");
}else
exit("<script language='javascript'>alert('添加失败，可能域名已存在！');history.go(-1);</script>");
} ?>
	<div class="col-sm-9 col-sm-offset-3 col-lg-10 col-lg-offset-2 main">			
		<div class="row">
			<ol class="breadcrumb">
				<li><a href="#"><span class="glyphicon glyphicon-home"></span></a></li>
				<li class="active">增加授权</li>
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
				<div class="panel panel-warning">
					<div class="panel-heading"><span class="glyphicon glyphicon-plus-sign"></span>
						新增站点（已购买者）
					</div>
					<div class="panel-body">
          <form action="./addsite.php" method="post" class="form-horizontal" role="form">
            <div class="input-group">
              <span class="input-group-addon">ＱＱ</span>
              <input type="text" name="qq" value="" class="form-control" placeholder="购买授权的QQ" autocomplete="off" required/>
            </div><br/>
            <div class="input-group">
                <span class="input-group-addon">授权版本</span>
              <select name="version" class="form-control">
		
							<option value="14">蜻蜓G服务版</option>
					<option value="13">蜻蜓G专业版</option>
					<option value="12">蜻蜓G旗舰版</option>
					
							<option value="11">蜻蜓Q服务版</option>
					<option value="10">蜻蜓Q专业版</option>
					<option value="9">蜻蜓Q旗舰版</option>
						
					<option value="8">蜻蜓F服务版</option>
					<option value="7">蜻蜓F专业版</option>
					<option value="6">蜻蜓F旗舰版</option>
					
					<option value="5">蜻蜓S服务版</option>
					<option value="4">蜻蜓S专业版</option>
					<option value="3">蜻蜓S旗舰版</option>
					<option value="2">松鼠服务版</option>
				
				<option value="0">松鼠专业版</option>
                <option value="1">松鼠旗舰版</option>
              </select>
            </div><br/>
            <div class="input-group">
              <span class="input-group-addon">域名</span>
              <input type="text" name="url" value="" class="form-control" placeholder="songshu.youyacao.com,www.youyacao.com" autocomplete="off" required/>
            </div><br/>
            <div class="form-group">
              <div class="col-sm-12"><input type="submit" value="添加" class="btn btn-primary form-control"/></div>
            </div>
          </form>
        </div>
        <div class="panel-footer">
          <span class="glyphicon glyphicon-info-sign"></span> 添多个域名请用英文逗号 , 隔开！
        </div>
      </div>
    </div>
  </div>
			
			
				</div><!--/.panel-->
			</div><!-- /.col-->
			
		</div><!-- /.row -->
		
	</div><!--/.main-->


</body>

</html>
