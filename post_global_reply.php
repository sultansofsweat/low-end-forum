<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Post reply page");
	
	$topic_id=0;
	$post_id=-1;
	$title="";
	$body="";
	
	/*$all_forums=get_forums();
	$postable_forums=array();
	
	$global_topics=array();
	$pinned_topic=array();
	$topics=array();*/
	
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
	if(isset($_GET['post_id']))
	{
		$post_id=intval(preg_replace("/[^0-9]/","",$_GET['post_id']));
	}
	if(isset($_POST['post_id']))
	{
		$post_id=intval(preg_replace("/[^0-9\-]/","",$_POST['post_id']));
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	$topic_info=get_topic($topic_id,true);
	
	if($user_level < 6)
	{
		die("<script type=\"text/javascript\">window.location = 'view_global_topic.php?topic_id=$topic_id'</script>");
	}
	
	$title="RE: " . $topic_info["Title"];
	if($post_id > -1)
	{
		$post=explode("\n",$topic_info["Posts"][$post_id]["Text"]);
		$lines=array();
		foreach($post as $line)
		{
			$split=str_split($line,100);
			foreach($split as $l)
			{
				$lines[]=$l;
			}
		}
		foreach($lines as $line)
		{
			$body.=" >    " . $line . "\n";
		}
		$title="RE: " . $topic_info["Posts"][$post_id]["Title"];
	}
	
	if(!empty($_POST['s']))
	{
		$title=htmlspecialchars($_POST['title']);
		$body=htmlspecialchars($_POST['body']);
		if($_POST['s'] != "Preview")
		{
			$created_time=time();
			
			$parent_post=max($post_id,0);
			$post=array("User"=>$_SESSION['user_id'],"Parent"=>$parent_post,"Title"=>$title,"Date"=>$created_time,"Text"=>$body,"Approved"=>1,"Deleted"=>0,"ReadBy"=>array($_SESSION['user_id']));
			$topic_info["Posts"][]=$post;
			
			$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
			
			$query=$db->prepare("UPDATE globaltopics SET lastpost = ?,posts = ? WHERE id = ?");
			$query->bindValue(1,$created_time,SQLITE3_INTEGER);
			$query->bindValue(2,serialize($topic_info["Posts"]),SQLITE3_TEXT);
			$query->bindValue(3,$topic_id,SQLITE3_INTEGER);
			$result=$query->execute();
			if($result !== false)
			{
				$good=true;
			}
			else
			{
				$good=false;
			}
			$query->close();
			
			$db->close();
			
			if($good === true)
			{
				echo("<p><b>Reply creation <span style=\"color:#00FF00;\">SUCCESSFUL</span></b>. You can <a href=\"view_global_topic.php?topic_id=$topic_id\">go back to the topic</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected to the topic.</p>");
				die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_global_topic.php?topic_id=$topic_id\"; },5000)</script>");
			}
			else
			{
				echo("<p><b>Reply creation <span style=\"color:#FF0000;\">FAILED</span></b>. There was an <b>internal error</b>. Please try again later.</p>");
			}
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Post Reply</title>
<link rel="stylesheet" href="<?php echo $stylesheet; ?>">
<script type="text/javascript">
function toggleEmoteBox() {
	if(document.getElementById('emoteBox').style.display == 'none') {
		document.getElementById('emoteBox').style.display = 'block';
		document.getElementById('boxToggle').value = 'Hide emoticon list';
	} else {
		document.getElementById('emoteBox').style.display = 'none';
		document.getElementById('boxToggle').value = 'Show emoticon list';
	}
}

function insertEmoticon(filename) {
	document.getElementById('body').value+=" [emote]" + filename + "[/emote]";
}
</script>
</head>
<body>
<?php if(!empty($forum_logo)) { echo("<p><img src=\"avatars/$forum_logo\" alt=\"Low End Forum Logo\" style=\"border:0px;\"></p>"); } ?>
<h1 style="text-decoration:underline;"><?php echo $forum_name; ?></h1>
<table>
<tr>
<td><?php display_header(); ?></td>
</tr>
</table>
<h2>Reply To Topic "<?php echo $topic_info["Title"]; ?>"</h2>
<p>If you are replying to a specific post, the text from that post will be quoted. <b>Please remove everything except the text that you actually wish to quote</b>! This is a common courtesy, and consistently quoting entire posts, especially if they are large, may result in moderator action.</p>
<?php
	if(!empty($_POST['s']) && !empty($title) && !empty($body))
	{
		echo("<table>");
		echo("<tr>");
		echo("<th colspan=\"2\">POST PREVIEW</th>");
		echo("</tr>");
		echo("<tr>");
		echo("<th style=\"text-align:right;\">Title</th>");
		echo("<td>$title</td>");
		echo("</tr>");
		echo("<tr>");
		echo("<th style=\"text-align:right;\">Content</th>");
		echo("<td>" . nl2br(process_bbcode($body)) . "<hr>");
		display_signature($_SESSION['user_id']);
		echo("</td>");
		echo("</tr>");
		echo("</table>");
		echo("<p></p>");
	}
?>
<form method="post" action="post_global_reply.php">
<input type="hidden" name="topic_id" value="<?php echo $topic_id; ?>">
<input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
Post title: <input type="text" name="title" value="<?php echo $title; ?>" required="required" size="40"><br><br>
Post body:<br>
<textarea id="body" name="body" required="required" rows="20" cols="150"><?php echo $body; ?></textarea><br>
Supported BBCodes: [b]###[/b],[i]###[/i],[u]###[/u],[url]###[/url] OR [url=###]optional text here[/url],[img]###[/img], [emote]###[/emote]<br><br>
<input type="button" id="boxToggle" value="Show emoticon list" onclick="toggleEmoteBox()"><br>
<div id="emoteBox" style="display:none;">
<?php
	$i=0;
	foreach(get_emoticon_list() as $filename)
	{
		$i++;
		echo("<img src=\"emoticons/$filename.gif\" alt=\"emoticon\" style=\"border:0px;\" onclick=\"insertEmoticon('$filename')\">&nbsp;");
		if($i >= 20)
		{
			echo("<br>");
			$i=0;
		}
	}
?>
</div><br><br>
<input type="submit" name="s" value="Create post">&nbsp;&nbsp;&nbsp;<input type="submit" name="s" value="Preview">
</form>
</body>
</html>