<?php
include("../api.inc.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>编辑授权-一颗优雅草科技授权系统</title>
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
				<li class="active">编辑授权</li>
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
if($_GET['my']=='edit') {
$id=intval($_GET['id']);
$row=$DB->get_row("SELECT * FROM auth_site WHERE id='{$id}' limit 1");
if($row=='')exit("<script language='javascript'>alert('授权平台不存在该记录！');history.go(-1);</script>");
if(isset($_POST['submit'])) {
	$uid=daddslashes($_POST['uid']);
	$url=daddslashes($_POST['url']);
	$version=daddslashes($_POST['version']);
	$authcode=daddslashes($_POST['authcode']);
	$sign=daddslashes($_POST['sign']);
	$active=intval($_POST['active']);
	if(strlen($authcode)!=32)showmsg('授权码格式错误！');
	else{
		$sql="update `auth_site` set `uid` ='{$uid}',`url` ='{$url}',`version` ='{$version}',`authcode` ='{$authcode}',`sign` ='{$sign}',`active` ='{$active}' where `id`='{$id}'";
		if($DB->query($sql))showmsg('修改成功！',1,$_POST['backurl']);
		else showmsg('修改失败！<br/>'.$DB->error(),4,$_POST['backurl']);
	}
}else{
?>
				
		<div class="row">
			<div class="col-md-12">
				<div class="panel panel-danger">
					<div class="panel-heading"><span class="glyphicon glyphicon-plus-sign"></span>
						编辑授权
					</div>
					<div class="panel-body">
          <div class="panel-body">
          <form action="./edit.php?my=edit&id=<?php echo $id; ?>" method="post" class="form-horizontal" role="form">
		  <input type="hidden" name="backurl" value="<?php echo $_SERVER['HTTP_REFERER']; ?>"/>
            <div class="form-group">
              <label class="col-sm-2 control-label">授权ＱＱ</label>
              <div class="col-sm-10"><input type="text" name="uid" value="<?php echo $row['uid']; ?>" class="form-control" required/></div>
            </div><br/>
            <div class="form-group">
              <label class="col-sm-2 control-label">授权版本</label>
              <div class="col-sm-10"><select name="version" class="form-control">
				<?php if($row['version']==1){?>
			
					
					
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
                
				<?php }else{?>
				
				
			
					
					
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
				<?php }?>
              </select></div>
            </div><br/>
			<div class="form-group">
              <label class="col-sm-2 control-label">授权域名</label>
              <div class="col-sm-10"><input type="text" name="url" value="<?php echo $row['url']; ?>" class="form-control" required/></div>
            </div><br/>
			<div class="form-group">
              <label class="col-sm-2 control-label">授权码</label>
              <div class="col-sm-10"><input type="text" name="authcode" value="<?php echo $row['authcode']; ?>" class="form-control"/></div>
            </div><br/>
			<div class="form-group">
              <label class="col-sm-2 control-label">特征码</label>
              <div class="col-sm-10"><input type="text" name="sign" value="<?php echo $row['sign']; ?>" class="form-control"/></div>
            </div><br/>
			<div class="form-group">
              <label class="col-sm-2 control-label">授权状态</label>
              <div class="col-sm-10"><select name="active" class="form-control">
				<?php if($row['active']==1){?>
                <option value="1">1_激活</option>
                <option value="0">0_封禁</option>
				<?php }else{?>
				<option value="0">0_封禁</option>
				<option value="1">1_激活</option>
				<?php }?>
              </select></div>
            </div><br/>
            <div class="form-group">
              <div class="col-sm-offset-2 col-sm-10"><input type="submit" name="submit" value="修改" class="btn btn-primary form-control"/><br/>
			  <a href="<?php echo $_SERVER['HTTP_REFERER']; ?>">返回授权列表</a></div>
            </div>
          </form>
        </div>
      </div>
<?php
}
}elseif($_GET['my']=='del'){
	$id=intval($_GET['id']);
	$row=$DB->get_row("SELECT * FROM auth_site WHERE id='{$id}' limit 1");
	$sql="DELETE FROM auth_site WHERE id='$id' limit 1";
	if($DB->query($sql)){showmsg('删除成功！',1,$_SERVER['HTTP_REFERER']);
		$city=get_ip_city($clientip);
		$DB->query("insert into `auth_log` (`uid`,`type`,`date`,`city`,`data`) values ('".$user."','删除站点','".$date."','".$city."','".$row['uid']."|".$row['url']."|".$row['authcode']."|".$row['sign']."')");
	}
	else showmsg('删除失败！<br/>'.$DB->error(),4,$_SERVER['HTTP_REFERER']);
}elseif($_GET['my']=='delpirate'){
	$url=daddslashes($_GET['url']);
	$sql="DELETE FROM auth_block WHERE url='$url' limit 1";
	if($DB->query($sql))showmsg('删除成功！',1,$_SERVER['HTTP_REFERER']);
	else showmsg('删除失败！<br/>'.$DB->error(),4,$_SERVER['HTTP_REFERER']);
}?>

    </div>
  </div>
			
				</div><!--/.panel-->
			</div><!-- /.col-->
			
		</div><!-- /.row -->
		
	</div><!--/.main-->

</body>

</html>
