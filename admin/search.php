<?php
include("../api.inc.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>搜索授权-一颗优雅草科技授权系统</title>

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
			<li class="active"><a href="search.php"><span class="glyphicon glyphicon-pencil"></span> 搜索授权</a></li>
			
			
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
				<li class="active">授权列表</li>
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
			<div class="col-lg-12">
				<div class="panel panel-primary">
					<div class="panel-heading"><span class="glyphicon glyphicon-question-sign"><span> 搜索授权</div>
					 <div class="panel-body">
          <form action="./list.php" method="get" class="form-inline" role="form">
            <div class="form-group">
              <label>类别</label>
              <select name="type" class="form-control">
                <option value="1">ＱＱ</option>
                <option value="2">域名</option>
                <option value="3">授权码</option>
                <option value="4">特征码</option>
              </select>
            </div>
            <div class="form-group">
              <label>内容</label>
              <input type="text" name="kw" value="" class="form-control" autocomplete="off" required/>
            </div>
			<div class="form-group">
              <select name="method" class="form-control">
                <option value="0">精确搜索</option>
                <option value="1">模糊搜索</option>
              </select>
            </div>
            <input type="submit" value="查询" class="btn btn-primary form-control"/>
          </form>
        </div>
      </div>
    </div>
  </div>
			</div><!-- /.col-->
		</div><!-- /.row -->
		
	</div><!--/.main-->

	
</body>

</html>
