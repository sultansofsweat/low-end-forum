<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Control Panel");
	
	$forum_id=0;
	$all_forums=get_forums();
	
	$global_topics=array();
	$pinned_topic=array();
	$topics=array();
	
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
		$forum_id=intval(preg_replace("/[^0-9]/","",$_GET['id']));
	}
	if(!empty($_POST['id']))
	{
		$forum_id=intval(preg_replace("/[^0-9]/","",$_POST['id']));
	}
	if(empty($all_forums[$forum_id]))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	$topics=get_topics_for_forum($forum_id);
	
	$forum_info=array();
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT name,modlevel,modoverride,pinnedtopic FROM forums WHERE id = ?");
	$query->bindValue(1,$forum_id,SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("Name"=>$result["Name"],"PinnedTopic"=>$result["PinnedTopic"],"ModLevel"=>$result["ModLevel"],"ModOverride"=>unserialize($result["ModOverride"]));
	}
	$results->finalize();
	$query->close();
	
	if($user_level < $forum_info["ModLevel"] && !in_array($_SESSION['user_id'],$forum_info["ModOverride"]))
	{
		die("<script type=\"text/javascript\">window.location = 'view_forum.php?forum_id=$forum_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		$topic_id=intval(preg_replace("/[^0-9]/","",$_POST['topic_id']));
		
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
			
		$query=$db->prepare("UPDATE forums SET pinnedtopic = ? WHERE id = ?");
		$query->bindValue(1,$topic_id,SQLITE3_INTEGER);
		$query->bindValue(2,$forum_id,SQLITE3_INTEGER);
		$result=$query->execute();
		if($result !== false)
		{
			$good=true;
		}
		$query->close();
		
		$db->close();
		
		echo("<p>Updated pinned topic.</p>");
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Edit Pinned Topic In Forum: <?php echo $forum_info["Name"]; ?></title>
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
<h2>Change Pinned Topic In Forum: <?php echo $forum_info["Name"]; ?></h2>
<form method="post" action="pin_topic.php">
<input type="hidden" name="s" value="y">
<input type="hidden" name="id" value="<?php echo $forum_id; ?>">
Select a topic to pin: <select name="topic_id">
<option value="">No pinned topic</option>
<?php
	foreach($topics as $id=>$info)
	{
		echo("<option value=\"$id\"");
		if($id == $forum_info["PinnedTopic"])
		{
			echo(" selected=\"selected\"");
		}
		echo(">" . $info["Title"] . " by " . get_username($info["Creator"]) . "</option>");
	}
?>
</select><br><br>
<input type="submit" value="Pin topic"><br><br>
<input type="button" value="Cancel" onclick="window.location = 'view_forum.php?forum_id=<?php echo $forum_id; ?>'">
</form>
</body>
</html>