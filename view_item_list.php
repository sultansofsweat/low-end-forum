<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Item list viewer");
	
	$list_id=0;
	$list_info=array();
	$list_options=array();
	$topic_info=array();
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	$init=get_initialization_status();
	
	if($init !== true || empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	if(!empty($_GET['id']))
	{
		$list_id=preg_replace("/[^0-9]/","",$_GET['id']);
	}
	if(empty($list_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$list_info=get_list_details($list_id);
	$list_options=get_list_options($list_id);
	$topic_info=get_topic($list_info["Topic"]);
	
	$forum_info=array();
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT postlevel,postoverride,modlevel,modoverride FROM forums WHERE id = ?");
	$query->bindValue(1,$topic_info["Forum"],SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("PostLevel"=>$result["PostLevel"],"PostOverride"=>unserialize($result["PostOverride"]),"ModLevel"=>$result["ModLevel"],"ModOverride"=>unserialize($result["ModOverride"]));
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	if(($user_level < $forum_info["PostLevel"] && !in_array($_SESSION['user_id'],$forum_info["PostOverride"])) || $user_level < 6 || $topic_info["Locked"] == 1 || $topic_info["Approved"] == 0 || $topic_info["Deleted"] == 1)
	{
		die("<script type=\"text/javascript\">window.location = 'view_topic.php?topic_id=$topic_id'</script>");
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - View Item List: <?php echo $list_info["Title"]; ?></title>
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
<h2>Item List: <?php echo $list_info["Title"]; ?></h2>
<p>List created by: <?php echo display_username($list_info["Creator"]); ?><br>
List created on: <?php echo print_date($list_info["Created"]); ?><br>
List last updated: <?php echo print_date($list_info["LastUpdated"]); ?><br>
Number of items on the list: <?php echo count($list_options); ?><br>
List status: 
<?php
	if($list_info["Open"] == 1)
	{
		echo("<span style=\"color:#00FF00;\"><b>OPEN</b></span>");
	}
	else
	{
		echo("<span style=\"color:#FF0000;\"><b>CLOSED</b></span>");
	}
	if($list_info["Deleted"] == 1)
	{
		echo("<br>This list is <span style=\"color:#FF0000;\"><b>DELETED</b></span>!");
	}
?>
</p>
<table>
<tr>
<td>
<?php
	echo("<a href=\"view_topic.php?topic_id=" . $list_info["Topic"] . "\">Back to parent topic</a>");
	if($list_info["Creator"] == $_SESSION['user_id'] || $user_level >= $forum_info["ModLevel"] || in_array($_SESSION['user_id'],$forum_info["ModOverride"]))
	{
		echo(" | <a href=\"add_item_to_list.php?id=$list_id\">Add item(s) to list</a>");
		if($list_info["Open"] == 1)
		{
			echo(" | <a href=\"close_list.php?id=$list_id\">Disallow selection of items</a>");
		}
		else
		{
			echo(" | <a href=\"open_list.php?id=$list_id\">Allow selection of items</a>");
		}
		if($list_info["Deleted"] == 1)
		{
			echo(" | <a href=\"undelete_list.php?id=$list_id\">Undelete this list</a>");
			if($user_level >= 8)
			{
				echo(" | <a href=\"permanently_delete_list.php?id=$list_id\">PERMANENTLY delete this list</a>");
			}
			else
			{
				echo(" | <span style=\"text-decoration:line-through;\">PERMANENTLY delete this list</span>");
			}
		}
		else
		{
			echo(" | <a href=\"delete_list.php?id=$list_id\">Delete this list</a>");
		}
	}
?>
</td>
</tr>
</table>
<p></p>
<table>
<tr>
<th colspan="4">Items On This List</th>
</tr>
<tr>
<td style="text-align:center; text-decoration:underline;"></td>
<td style="text-align:center; text-decoration:underline;">Item Name</td>
<td style="text-align:center; text-decoration:underline;">User(s) Tentative About This Item</td>
<td style="text-align:center; text-decoration:underline;">User(s) Committed To This Item</td>
</tr>
<?php
	if(count($list_options) > 0)
	{
		foreach($list_options as $option_id=>$option)
		{
			$bgcolour="rgba(255,255,255,0);";
			if(!empty($option["Deleted"]))
			{
				$bgcolour="rgba(255,0,0,0.2);";
			}
			echo("<tr>");
			echo("<td style=\"width:15%; background-color:$bgcolour;\">");
			if($list_info["Open"] == 1 && $list_info["Deleted"] == 0 && $list_info["Creator"] != $_SESSION['user_id'])
			{
				echo("<a href=\"choose_item.php?id=$option_id\">Select</a> | ");
			}
			else
			{
				echo("<span style=\"text-decoration:line-through;\">Select</span> | ");
			}
			if($list_info["Creator"] == $_SESSION['user_id'] || $user_level >= $forum_info["ModLevel"] || in_array($_SESSION['user_id'],$forum_info["ModOverride"]))
			{
				echo("<a href=\"assign_item.php?id=$option_id\">Assign</a> | ");
				echo("<a href=\"edit_item.php?id=$option_id\">Edit</a> | ");
				if($option["Deleted"] == 1)
				{
					echo("<a href=\"undelete_item.php?id=$option_id\">Undelete</a>");
					if($user_level >= 8)
					{
						echo(" | <a href=\"permanently_delete_item.php?id=$option_id\">PERMANENTLY delete</a>");
					}
					else
					{
						echo(" | <span style=\"text-decoration:line-through;\">PERMANENTLY delete</span>");
					}
				}
				else
				{
					echo("<a href=\"delete_item.php?id=$option_id\">Delete</a>");
				}
			}
			else
			{
				echo("<span style=\"text-decoration:line-through;\">Assign</span> | ");
				echo("<span style=\"text-decoration:line-through;\">Edit</span> | ");
				if($option["Deleted"] == 1)
				{
					echo("<span style=\"text-decoration:line-through;\">Undelete</span> | <span style=\"text-decoration:line-through;\">PERMANENTLY delete</span>");
				}
				else
				{
					echo("<span style=\"text-decoration:line-through;\">Delete</span>");
				}
			}
			echo("</td>");
			echo("<td style=\"text-align:center; background-color:$bgcolour;\"><b>" . $option["Name"] . "</b></td>");
			echo("<td style=\"width:15%; background-color:$bgcolour;\">");
			$user_list=array();
			foreach($option["TentativeUsers"] as $user_id)
			{
				$user_list[]=display_username($user_id);
			}
			echo implode(",",$user_list);
			echo("</td>");
			echo("<td style=\"width:15%; background-color:$bgcolour;\">");
			$user_list=array();
			foreach($option["CommittedUsers"] as $user_id)
			{
				$user_list[]=display_username($user_id);
			}
			echo implode(",",$user_list);
			echo("</td>");
			echo("</tr>");
		}
	}
	else
	{
		echo("<td colspan=\"4\" style=\"text-align:center;\"><i>There are no items on this list at present.</i></td>");
	}
?>
</table>
</body>
</html>