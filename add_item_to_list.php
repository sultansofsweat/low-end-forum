<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Item list edit page");
	
	$list_id=0;
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	$init=get_initialization_status();
	
	if($init !== true || empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	if(!empty($_GET['id']))
	{
		$list_id=preg_replace("/[^0-9]/","",$_GET['id']);
	}
	if(!empty($_POST['list_id']))
	{
		$list_id=preg_replace("/[^0-9]/","",$_POST['list_id']);
	}
	if(empty($list_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	$list_info=get_list_details($list_id);
	$topic_info=get_topic($list_info["Topic"]);
	
	$forum_info=array();
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT modlevel,modoverride FROM forums WHERE id = ?");
	$query->bindValue(1,$topic_info["Forum"],SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("ModLevel"=>$result["ModLevel"],"ModOverride"=>unserialize($result["ModOverride"]));
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	$is_modable=false;
	if($user_level >= $forum_info["ModLevel"] || in_array($_SESSION['user_id'],$forum_info["ModOverride"]) || $list_info["Creator"] == $_SESSION['user_id'])
	{
		$is_modable=true;
	}
	
	if($is_modable === false || $list_info["Deleted"] == 1)
	{
		die("<script type=\"text/javascript\">window.location = 'view_item_list.php?id=$list_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		$options=explode("\n",htmlspecialchars($_POST['options']));
		
		if(!empty($options))
		{
			$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
			
			$name="";
			$query=$db->prepare("INSERT INTO itemlistitems(listid,name,tentativeusers,committedusers) VALUES (?,?,?,?)");
			$query->bindValue(1,$list_id,SQLITE3_INTEGER);
			$query->bindParam(2,$name,SQLITE3_TEXT);
			$query->bindValue(3,serialize(array()),SQLITE3_TEXT);
			$query->bindValue(4,serialize(array()),SQLITE3_TEXT);
			foreach($options as $name)
			{
				$query->execute();
				$query->reset();
			}
			$query->close();
			
			$query=$db->prepare("UPDATE itemlists SET lastupdated = ? WHERE id = ?");
			$query->bindValue(1,time(),SQLITE3_INTEGER);
			$query->bindValue(2,$list_id,SQLITE3_INTEGER);
			$query->execute();
			$query->close();
				
			$db->close();
			echo("<p><b>Item list updated <span style=\"color:#00FF00;\">SUCCESSFULLY</span></b>. You can <a href=\"view_item_list.php?id=$list_id\">view the item list</a>, <a href=\"view_topic.php?topic_id=" . $list_info["Topic"] . "\">go back to the topic</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected to the list.</p>");
			die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_item_list.php?list_id=$list_id\"; },5000)</script>");
		}
		else
		{
			echo("<p><b>Item list update <span style=\"color:#FF0000;\">FAILED</span></b>. Check your submitted data.</p>");
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Add Item To List</title>
<link rel="stylesheet" href="<?php echo $stylesheet; ?>">
</head>
<body>
<?php if(!empty($forum_logo)) { echo("<p><img src=\"avatars/$forum_logo\" alt=\"Low End Forum Logo\" style=\"border:0px;\"></p>"); } ?>
<h1 style="text-decoration:underline;"><?php echo $forum_name; ?></h1>
<table>
<tr>
<td><?php display_header(); ?></td>
</tr>
</table>
<h2>Add Item(s) To List "<?php echo $list_info["Title"]; ?>"</h2>
<form method="post" action="add_item_to_list.php">
<input type="hidden" name="s" value="y">
<input type="hidden" name="list_id" value="<?php echo $list_id; ?>">
Enter your additional items, one per line, below:<br>
<textarea name="options" required="required" rows="10" cols="50"></textarea><br><br>
<input type="submit" value="Add to list">
</form>
</body>
</html>