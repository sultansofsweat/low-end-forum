<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Item list creation page");
	
	$topic_id=0;
	
	$title="";
	$options=array();
	$multi_select=0;
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	$init=get_initialization_status();
	
	if($init !== true || empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	if(!empty($_GET['topic_id']))
	{
		$topic_id=intval(preg_replace("/[^0-9]/","",$_GET['topic_id']));
	}
	if(!empty($_POST['topic_id']))
	{
		$topic_id=intval(preg_replace("/[^0-9]/","",$_POST['topic_id']));
	}
	if(empty($topic_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	$topic_info=get_topic($topic_id);
	
	$forum_info=array();
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT postlevel,postoverride FROM forums WHERE id = ?");
	$query->bindValue(1,$topic_info["Forum"],SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("PostLevel"=>$result["PostLevel"],"PostOverride"=>unserialize($result["PostOverride"]));
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	if(($user_level < $forum_info["PostLevel"] && !in_array($_SESSION['user_id'],$forum_info["PostOverride"])) || $user_level < 6 || $topic_info["Locked"] == 1 || $topic_info["Approved"] == 0 || $topic_info["Deleted"] == 1)
	{
		die("<script type=\"text/javascript\">window.location = 'view_topic.php?topic_id=$topic_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		$title=htmlspecialchars($_POST['title']);
		$options=explode("\n",htmlspecialchars($_POST['options']));
		$open=0;
		foreach(array_keys($options) as $key)
		{
			$options[$key]=trim($options[$key]);
		}
		if(!empty($_POST['open']))
		{
			$open=1;
		}
		
		if(!empty($options) && !empty($title))
		{
			$created_time=time();
			
			$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
			
			$query=$db->prepare("INSERT INTO itemlists(topic,title,creator,created,lastupdated,open) VALUES (?,?,?,?,?,?)");
			$query->bindValue(1,$topic_id,SQLITE3_INTEGER);
			$query->bindValue(2,$title,SQLITE3_TEXT);
			$query->bindValue(3,$_SESSION['user_id'],SQLITE3_INTEGER);
			$query->bindValue(4,$created_time,SQLITE3_INTEGER);
			$query->bindValue(5,$created_time,SQLITE3_INTEGER);
			$query->bindValue(6,$open,SQLITE3_INTEGER);
			$query->execute();
			$query->close();
			
			$list_id=0;
			$query=$db->prepare("SELECT id FROM itemlists WHERE creator = ? AND created = ?");
			$query->bindValue(1,$_SESSION['user_id'],SQLITE3_INTEGER);
			$query->bindValue(2,$created_time,SQLITE3_INTEGER);
			$results=$query->execute();
			while($result=$results->fetchArray(SQLITE3_ASSOC))
			{
				$list_id=$result["ID"];
			}
			$results->finalize();
			$query->close();
			
			if(!empty($list_id))
			{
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
				$db->close();
				echo("<p><b>Item list created <span style=\"color:#00FF00;\">SUCCESSFULLY</span></b>. You can <a href=\"view_item_list.php?id=$list_id\">view the item list</a>, <a href=\"view_topic.php?topic_id=$topic_id\">go back to the topic</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected to the topic.</p>");
				die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_topic.php?topic_id=$topic_id\"; },5000)</script>");
			}
			else
			{
				$db->close();
				echo("<p><b>Item list creation <span style=\"color:#FF0000;\">FAILED</span></b>. There was an <b>internal error</b>. Please try again later.</p>");
			}
		}
		else
		{
			echo("<p><b>Item list creation <span style=\"color:#FF0000;\">FAILED</span></b>. Check your submitted data.</p>");
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Create Item List</title>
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
<h2>Create Item List In Topic "<?php echo $topic_info["Title"]; ?>"</h2>
<p>This is largely intended for buying, selling, trading, or other "wish list" type things. Most things probably would be better off with a <a href="create_poll.php?topic_id=<?php echo $topic_id; ?>">poll</a> or <a href="create_selector.php?topic_id=<?php echo $topic_id; ?>">option selector</a> instead.</p>
<form method="post" action="create_itemlist.php">
<input type="hidden" name="s" value="y">
<input type="hidden" name="topic_id" value="<?php echo $topic_id; ?>">
List title: <input type="text" name="title" value="<?php echo $title; ?>" required="required" size="40"><br><br>
Enter your initial list of options, one per line, below:<br>
<textarea name="options" required="required" rows="10" cols="50"><?php echo implode("\n",$options); ?></textarea><br><br>
<input type="checkbox" name="open" value="y" checked="checked"> Allow users to select options<br><br>
Note that if you want to add users to items yourself, you must edit the items after the list is created.<br>
Please keep your options relatively short; extended descriptions about conditions, contents, etc should be made in a forum post!<br><br>
<input type="submit" value="Create list">
</form>
</body>
</html>