<?php
class News {
	private $id;
	private $title;
	private $content;
	private $author;
	private $date;

	public function __construct(){

	}

	public function getId(){
		return $this->id;
	}

	public function setId($id){
		$this->id = $id;
		return $this;
	}

	public function getTitle(){
		return parseSpecial($this->title);
	}

	public function setTitle($title) {
		$this->title = $title;
		return $this;
	}

	public function getContent() {
		return $this->autoLink(parse_smilies(nl2br(parseSpecial($this->content))));
	}

	public function setContent($content){
		$this->content = $content;
		return $this;
	}

	public function getAuthor(){
		return getNameById($this->author);
	}

	public function setAuthor($author){
		$this->author = $author;
		return $this;
	}

	public function getDate(){
		return strftime("%d. %B %Y um %H:%M Uhr",$this->date);
	}

	public function setDate($date){
		$this->date = $date;
		return $this;
	}


	public static function getNews($limit){
		$result_news=dbquery("SELECT `n_time`,`n_author`,`n_title`,`n_content`,`n_id` FROM `news` ORDER BY `n_id` DESC LIMIT ".dbescape($limit));
		$news = [];
		$currentNews = null;
		while ($d = dbarray($result_news)) {
        		$currentNews = new News();
	        	$currentNews->setTitle($d['n_title']);
	        	$currentNews->setContent($d['n_content']);
	        	$currentNews->setDate($d['n_time']);
	        	$currentNews->setAuthor($d['n_author']);
	        	$currentNews->setId($d['n_id']);
	        	$news[] = $currentNews;
		}

		if(isset($_SESSION['angemeldet']) && $_SESSION['angemeldet']){
        		dbquery("UPDATE `userData` SET `u_lastnews`=(SELECT n_id FROM news ORDER BY n_id DESC LIMIT 1) WHERE `u_id`={$_SESSION['u_id']}");
		}
		return $news;
	}

	private function autoLink($content){
		$parsed = preg_replace("/\[burl=(.+)\](.+)\[\/burl\]/i","<a href=\"$1\" target=\"_blank\" title=\"$2\">$2</a>", preg_replace("/\[url=(.+)\](.+)\[\/url\]/i","<a href=\"$1\" title=\"$2\">$2</a>", $content));
		return $parsed;
	}

}
