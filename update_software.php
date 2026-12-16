<?php
	session_start();
	
	require("functions.php");
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	if(empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	if($user_level < 9)
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Finish Software Update</title>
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
<h2 style="text-align:center;">Finish Software Update</h2>
<p>This will make any final changes to the forum database, and will check to make sure that you have everything in place to complete the upgrade.<br>
Please make sure to read the release notes on Github for further actions required!</p>
<hr>
<?php
	echo("<pre>LOW END FORUM SOFTWARE UPGRADE - VERSION 1.6\n\n");
	echo("Checking for presence of emoticon directory...");
	$emoticon_dir_exists=false;
	if(file_exists("/var/www/lef-db/emoticons") && is_dir("/var/www/lef-db/emoticons"))
	{
		$emoticon_dir_exists=true;
	}
	if(!empty($emoticon_dir_exists))
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Please move the \"emoticons\" directory to \"/var/www/lef-db\"!\n");
	}
	echo("Checking for presence of emoticon symlink...");
	$emoticon_link_exists=false;
	if(file_exists("emoticons"))
	{
		$emoticon_link_exists=true;
	}
	if(!empty($emoticon_link_exists))
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Please create a symlink from \"emoticons\" to \"/var/www/lef-db/emoticons\"!\n");
	}
	echo("Checking for writability of emoticon directory...");
	$emoticon_writable=false;
	$fh=fopen("emoticons/test",'w');
	if(!empty($fh))
	{
		fclose($fh);
		unlink("emoticons/test");
		$emoticon_writable=true;
	}
	if(!empty($emoticon_writable))
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Please make \"/var/www/lef-db/emoticons\" writable by the web server user!\n");
	}
	if(!empty($emoticon_dir_exists) && !empty($emoticon_link_exists) && !empty($emoticon_writable))
	{
		echo("Checking for presence of \"emoticons\" setting in database...");
		$emoticon_present=false;
		if(!empty(get_setting("emoticons")))
		{
			$emoticon_present=true;
		}
		if(!empty($emoticon_present))
		{
			echo("PRESENT!\n");
		}
		else
		{
			echo("NOT PRESENT!\n");
		}
		if($emoticon_present === false)
		{
			echo("Adding \"emoticons\" setting to database...");
			$debug=false;
			$emoticon_list="a:40:{i:0;s:7:\"biggrin\";i:1;s:5:\"happy\";i:2;s:7:\"neutral\";i:3;s:3:\"sad\";i:4;s:5:\"angry\";i:5;s:4:\"razz\";i:6;s:9:\"greengrin\";i:7;s:4:\"wink\";i:8;s:3:\"cry\";i:9;s:8:\"confused\";i:10;s:5:\"crazy\";i:11;s:3:\"eek\";i:12;s:3:\"wtf\";i:13;s:3:\"wut\";i:14;s:7:\"problem\";i:15;s:8:\"question\";i:16;s:11:\"exclamation\";i:17;s:4:\"idea\";i:18;s:7:\"thumbup\";i:19;s:9:\"thumbdown\";i:20;s:5:\"angel\";i:21;s:5:\"arrow\";i:22;s:4:\"clap\";i:23;s:4:\"cool\";i:24;s:11:\"embarrassed\";i:25;s:4:\"evil\";i:26;s:7:\"eyeroll\";i:27;s:5:\"geek1\";i:28;s:5:\"geek2\";i:29;s:3:\"lol\";i:30;s:5:\"lolno\";i:31;s:3:\"shh\";i:32;s:6:\"shifty\";i:33;s:4:\"sick\";i:34;s:6:\"silent\";i:35;s:9:\"surprised\";i:36;s:8:\"thinking\";i:37;s:7:\"twisted\";i:38;s:4:\"wave\";i:40;s:4:\"yawn\";}";
			$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
			$query=$db->prepare("INSERT INTO settings(name,value) VALUES (?,?)");
			$query->bindValue(1,"emoticons",SQLITE3_TEXT);
			$query->bindValue(2,$emoticon_list,SQLITE3_TEXT);
			$debug=$query->execute();
			$query->close();
			$db->close();
			if($debug !== false)
			{
				echo("done.\n");
			}
			else
			{
				echo("FAILED! Internal error. Try again later.\n");
			}
		}
		else
		{
			echo("Adding \"emoticons\" setting to database...SKIPPED\n");
		}
	}
	else
	{
		echo("Checking for presence of \"emoticons\" setting in database...SKIPPED\n");
		echo("Adding \"emoticons\" setting to database...SKIPPED\n");
	}
	echo("Adding database table \"Selection\" (if it doesn't exist)...");
	$create_statement="CREATE TABLE IF NOT EXISTS \"Selection\" (
	\"ID\"	INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	\"Topic\"	INTEGER NOT NULL,
	\"Name\"	TEXT NOT NULL,
	\"CreatedBy\"	INTEGER NOT NULL,
	\"Opened\"	INTEGER NOT NULL,
	\"Closed\"	INTEGER NOT NULL DEFAULT 0,
	\"MultiSelect\"	INTEGER NOT NULL,
	\"Options\"	TEXT NOT NULL,
	\"Deleted\"	INTEGER NOT NULL DEFAULT 0,
	FOREIGN KEY(\"CreatedBy\") REFERENCES \"Users\"(\"ID\") ON DELETE RESTRICT ON UPDATE CASCADE,
	FOREIGN KEY(\"Topic\") REFERENCES \"Topics\"(\"ID\") ON DELETE CASCADE ON UPDATE CASCADE
)";
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
	$debug=$db->exec($create_statement);
	$db->close();
	if($debug !== false)
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Internal error. Try again later.\n");
	}
	echo("Adding database table \"ItemLists\" (if it doesn't exist)...");
	$create_statement="CREATE TABLE IF NOT EXISTS \"ItemLists\" (
	\"ID\"	INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	\"Topic\"	INTEGER NOT NULL,
	\"Title\"	TEXT NOT NULL,
	\"Creator\"	INTEGER NOT NULL,
	\"Created\"	INTEGER NOT NULL,
	\"LastUpdated\"	INTEGER NOT NULL,
	\"Open\"	INTEGER NOT NULL DEFAULT 1,
	\"Deleted\"	INTEGER NOT NULL DEFAULT 0,
	FOREIGN KEY(\"Topic\") REFERENCES \"Topics\"(\"ID\") ON DELETE CASCADE ON UPDATE CASCADE,
	FOREIGN KEY(\"Creator\") REFERENCES \"Users\"(\"ID\") ON DELETE RESTRICT ON UPDATE CASCADE
)";
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
	$debug=$db->exec($create_statement);
	$db->close();
	if($debug !== false)
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Internal error. Try again later.\n");
	}
	echo("Adding database table \"ItemListItems\" (if it doesn't exist)...");
	$create_statement="CREATE TABLE IF NOT EXISTS \"ItemListItems\" (
	\"ID\"	INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	\"ListID\"	INTEGER NOT NULL,
	\"Name\"	TEXT NOT NULL,
	\"TentativeUsers\"	TEXT NOT NULL,
	\"CommittedUsers\"	TEXT NOT NULL,
	\"Deleted\"	INTEGER NOT NULL DEFAULT 0,
	FOREIGN KEY(\"ListID\") REFERENCES \"ItemLists\"(\"ID\") ON DELETE CASCADE ON UPDATE CASCADE
)";
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
	$debug=$db->exec($create_statement);
	$db->close();
	if($debug !== false)
	{
		echo("done.\n");
	}
	else
	{
		echo("FAILED! Internal error. Try again later.\n");
	}
	echo("Checking for presence of INIT script...");
	$init_script_exists=false;
	if(file_exists("init.php"))
	{
		$init_script_exists=true;
	}
	if(empty($init_script_exists))
	{
		echo("NOT PRESENT.\n");
	}
	else
	{
		echo("PRESENT! Please delete the \"init.php\" script manually, it is not needed!\n");
	}
	echo("Checking for presence of 'AutoRead' field in both forum and user database tables...");
	$forum_exists=false;
	$user_exists=false;
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
	$query=$db->prepare("SELECT COUNT(*) AS field_exists FROM pragma_table_info('Forums') WHERE name = 'AutoRead'");
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		if(!empty($result["field_exists"]))
		{
			$forum_exists=true;
		}
	}
	$results->finalize();
	$query->close();
	$query=$db->prepare("SELECT COUNT(*) AS field_exists FROM pragma_table_info('Users') WHERE name = 'AutoRead'");
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		if(!empty($result["field_exists"]))
		{
			$user_exists=true;
		}
	}
	$results->finalize();
	$query->close();
	echo("done.\n");
	if($forum_exists !== true)
	{
		$temp_forum_statement="CREATE TABLE \"TempForums\" (
	\"ID\"	INTEGER NOT NULL,
	\"ForumGroup\"	INTEGER NOT NULL,
	\"Name\"	TEXT NOT NULL,
	\"Description\"	TEXT NOT NULL,
	\"ViewLevel\"	INTEGER NOT NULL,
	\"ViewOverride\"	TEXT NOT NULL,
	\"ModLevel\"	INTEGER NOT NULL,
	\"ModOverride\"	TEXT NOT NULL,
	\"PostLevel\"	INTEGER NOT NULL,
	\"PostOverride\"	TEXT NOT NULL,
	\"ShowToAll\"	INTEGER NOT NULL DEFAULT 0,
	\"PinnedTopic\"	INTEGER,
	PRIMARY KEY(\"ID\")
)";
		$forum_statement="CREATE TABLE \"Forums\" (
	\"ID\"	INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	\"ForumGroup\"	INTEGER NOT NULL,
	\"Name\"	TEXT NOT NULL,
	\"Description\"	TEXT NOT NULL,
	\"ViewLevel\"	INTEGER NOT NULL,
	\"ViewOverride\"	TEXT NOT NULL,
	\"ModLevel\"	INTEGER NOT NULL,
	\"ModOverride\"	TEXT NOT NULL,
	\"PostLevel\"	INTEGER NOT NULL,
	\"PostOverride\"	TEXT NOT NULL,
	\"ShowToAll\"	INTEGER NOT NULL DEFAULT 0,
	\"PinnedTopic\"	INTEGER,
	\"AutoRead\"	INTEGER NOT NULL DEFAULT 0,
	FOREIGN KEY(\"ForumGroup\") REFERENCES \"ForumGroups\"(\"ID\") ON DELETE RESTRICT ON UPDATE CASCADE,
	FOREIGN KEY(\"PinnedTopic\") REFERENCES \"Topics\"(\"ID\") ON DELETE SET NULL ON UPDATE CASCADE
)";
		echo("Backing up database prior to schema change...");
		$debug=@copy("/var/www/lef-db/database.sqlite","/var/www/lef-db/database-BEFORE_UPDATE_ON_FORUM.sqlite");
		if($debug === true)
		{
			echo("done.\n");
		}
		else
		{
			echo("FAILED. You won't be able to rollback if a problem occurs!\n");
		}
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		
		echo("Getting internal forum counter...");
		$sqlite_seq=0;
		$query=$db->prepare("SELECT seq FROM sqlite_sequence WHERE name = ?");
		$query->bindValue(1,"Forums",SQLITE3_TEXT);
		$results=$query->execute();
		while($result=$results->fetchArray(SQLITE3_ASSOC))
		{
			$sqlite_seq=$result["seq"];
		}
		$results->finalize();
		$query->close();
		echo("done. Forum counter is $sqlite_seq.\nAdding temporary forum table...");
		$debug=$db->exec($temp_forum_statement);
		if($debug === true)
		{
			echo("done.\nCopying forum information to temporary table...");
			$debug=$db->exec("INSERT INTO tempforums(id,forumgroup,name,description,viewlevel,viewoverride,modlevel,modoverride,postlevel,postoverride,showtoall,pinnedtopic) SELECT * FROM forums");
			if($debug === true)
			{
				echo("done.\nDropping existing forum table...");
				$debug=$db->exec("DROP TABLE \"Forums\"");
				if($debug === true)
				{
					echo("done.\nCreating new forum table with updated schema...");
					$debug=$db->exec($forum_statement);
					if($debug === true)
					{
						echo("done.\nCopying data back from temporary storage...");
						$debug=$db->exec("INSERT INTO forums(id,forumgroup,name,description,viewlevel,viewoverride,modlevel,modoverride,postlevel,postoverride,showtoall,pinnedtopic) SELECT * FROM tempforums");
						if($debug === true)
						{
							echo("done.\nDeleting temporary forum table...");
							$debug=$db->exec("DROP TABLE \"TempForums\"");
							if($debug === true)
							{
								echo("done.\n");
							}
							else
							{
								echo("FAILED.\n");
							}
							echo("Ensuring forum counter is up to date...");
							$query=$db->prepare("REPLACE INTO sqlite_sequence(name,seq) VALUES (?,?)");
							$query->bindValue(1,"Forums",SQLITE3_TEXT);
							$query->bindValue(2,$sqlite_seq,SQLITE3_INTEGER);
							$debug=$query->execute();
							$query->close();
							if($debug !== false)
							{
								echo("done.\n");
							}
							else
							{
								echo("FAILED.\n");
							}
						}
						else
						{
							echo("FAILED. There WILL be problems, you need to rollback your database!!!\nDeleting temporary forum table...SKIPPED.\nEnsuring forum counter is up to date...SKIPPED.\n");
						}
					}
					else
					{
						echo("FAILED. There WILL be problems, you need to rollback your database!!!\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary forum table...SKIPPED.\nEnsuring forum counter is up to date...SKIPPED.\n");
					}
				}
				else
				{
					echo("FAILED.\nCreating new forum table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary forum table...SKIPPED.\nEnsuring forum counter is up to date...SKIPPED.\n");
				}
			}
			else
			{
				echo("FAILED.\nDropping existing forum table...SKIPPED.\nCreating new forum table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary forum table...SKIPPED.\nEnsuring forum counter is up to date...SKIPPED.\n");
			}
		}
		else
		{
			echo("FAILED.\nCopying forum information to temporary table...SKIPPED.\nDropping existing forum table...SKIPPED.\nCreating new forum table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary forum table...SKIPPED.\nEnsuring forum counter is up to date...SKIPPED.\n");
		}
		$db->close();
	}
	else
	{
		echo("Updating database schema for forum table...SKIPPED, schema already updated.\n");
	}
	if($user_exists !== true)
	{
		$temp_user_statement="CREATE TABLE \"TempUsers\" (
	\"ID\"	INTEGER NOT NULL,
	\"Username\"	TEXT NOT NULL,
	\"Password\"	TEXT NOT NULL,
	\"Joined\"	INTEGER NOT NULL,
	\"LastLogin\"	INTEGER NOT NULL,
	\"Level\"	INTEGER NOT NULL DEFAULT 0,
	\"Age\"	INTEGER NOT NULL DEFAULT 0,
	\"Location\"	TEXT NOT NULL DEFAULT '',
	\"TZOffset\"	INTEGER NOT NULL DEFAULT 0,
	\"Bio\"	TEXT NOT NULL DEFAULT '',
	\"Signature\"	TEXT NOT NULL DEFAULT '',
	\"Tag\"	INTEGER,
	\"Avatar\"	TEXT NOT NULL DEFAULT '',
	\"Theme\"	TEXT NOT NULL DEFAULT '',
	\"Warnings\"	INTEGER NOT NULL DEFAULT 0,
	PRIMARY KEY(\"ID\")
)";
		$user_statement="CREATE TABLE \"Users\" (
	\"ID\"	INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT UNIQUE,
	\"Username\"	TEXT NOT NULL,
	\"Password\"	TEXT NOT NULL,
	\"Joined\"	INTEGER NOT NULL,
	\"LastLogin\"	INTEGER NOT NULL,
	\"Level\"	INTEGER NOT NULL DEFAULT 0,
	\"Age\"	INTEGER NOT NULL DEFAULT 0,
	\"Location\"	TEXT NOT NULL DEFAULT '',
	\"TZOffset\"	INTEGER NOT NULL DEFAULT 0,
	\"Bio\"	TEXT NOT NULL DEFAULT '',
	\"Signature\"	TEXT NOT NULL DEFAULT '',
	\"Tag\"	INTEGER,
	\"Avatar\"	TEXT NOT NULL DEFAULT '',
	\"Theme\"	TEXT NOT NULL DEFAULT '',
	\"Warnings\"	INTEGER NOT NULL DEFAULT 0,
	\"AutoRead\"	INTEGER NOT NULL DEFAULT 0,
	FOREIGN KEY(\"Tag\") REFERENCES \"Tags\"(\"ID\") ON DELETE SET NULL ON UPDATE CASCADE
)";
		echo("Backing up database prior to schema change...");
		$debug=@copy("/var/www/lef-db/database.sqlite","/var/www/lef-db/database-BEFORE_UPDATE_ON_USER.sqlite");
		if($debug === true)
		{
			echo("done.\n");
		}
		else
		{
			echo("FAILED. You won't be able to rollback if a problem occurs!\n");
		}
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		
		echo("Getting internal user counter...");
		$sqlite_seq=0;
		$query=$db->prepare("SELECT seq FROM sqlite_sequence WHERE name = ?");
		$query->bindValue(1,"Users",SQLITE3_TEXT);
		$results=$query->execute();
		while($result=$results->fetchArray(SQLITE3_ASSOC))
		{
			$sqlite_seq=$result["seq"];
		}
		$results->finalize();
		$query->close();
		echo("done. User counter is $sqlite_seq.\nAdding temporary user table...");
		$debug=$db->exec($temp_user_statement);
		if($debug === true)
		{
			echo("done.\nCopying user information to temporary table...");
			$debug=$db->exec("INSERT INTO tempusers(id,username,password,joined,lastlogin,level,age,location,tzoffset,bio,signature,tag,avatar,theme,warnings) SELECT * FROM users");
			if($debug === true)
			{
				echo("done.\nDropping existing user table...");
				$debug=$db->exec("DROP TABLE \"Users\"");
				if($debug === true)
				{
					echo("done.\nCreating new user table with updated schema...");
					$debug=$db->exec($user_statement);
					if($debug === true)
					{
						echo("done.\nCopying data back from temporary storage...");
						$debug=$db->exec("INSERT INTO users(id,username,password,joined,lastlogin,level,age,location,tzoffset,bio,signature,tag,avatar,theme,warnings) SELECT * FROM tempusers");
						if($debug === true)
						{
							echo("done.\nDeleting temporary user table...");
							$debug=$db->exec("DROP TABLE \"TempUsers\"");
							if($debug === true)
							{
								echo("done.\n");
							}
							else
							{
								echo("FAILED.\n");
							}
							echo("Ensuring user counter is up to date...");
							$query=$db->prepare("REPLACE INTO sqlite_sequence(name,seq) VALUES (?,?)");
							$query->bindValue(1,"Users",SQLITE3_TEXT);
							$query->bindValue(2,$sqlite_seq,SQLITE3_INTEGER);
							$debug=$query->execute();
							$query->close();
							if($debug !== false)
							{
								echo("done.\n");
							}
							else
							{
								echo("FAILED.\n");
							}
						}
						else
						{
							echo("FAILED. There WILL be problems, you need to rollback your database!!!\nDeleting temporary user table...SKIPPED.\nEnsuring user counter is up to date...SKIPPED.\n");
						}
					}
					else
					{
						echo("FAILED. There WILL be problems, you need to rollback your database!!!\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary user table...SKIPPED.\nEnsuring user counter is up to date...SKIPPED.\n");
					}
				}
				else
				{
					echo("FAILED.\nCreating new user table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary user table...SKIPPED.\nEnsuring user counter is up to date...SKIPPED.\n");
				}
			}
			else
			{
				echo("FAILED.\nDropping existing user table...SKIPPED.\nCreating new user table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary user table...SKIPPED.\nEnsuring user counter is up to date...SKIPPED.\n");
			}
		}
		else
		{
			echo("FAILED.\nCopying user information to temporary table...SKIPPED.\nDropping existing user table...SKIPPED.\nCreating new user table with updated schema...SKIPPED.\nCopying data back from temporary storage...SKIPPED.\nDeleting temporary user table...SKIPPED.\nEnsuring user counter is up to date...SKIPPED.\n");
		}
		$db->close();
	}
	else
	{
		echo("Updating database schema for user table...SKIPPED, schema already updated.\n");
	}
	echo("\nDONE ALL STEPS. Please check above for further actions needed, and manually delete this \"upgrade_software.php\" file!");
	echo("</pre>");
?>
</body>
</html>