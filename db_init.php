<?php
// --- [設定の物語：PHPがデータベースにアクセスするための鍵を準備する] ---

// [情報をどこから受け取り]：サーバーの基本設定情報を定義。
// [変数とその意味]：
// const DB_HOST = "localhost" ; //データベースの住所
// const DB_NAME = "positive_words_analysis"; //DBの名前
// const DB_USER = "root"; //データベースに入るためのユーザー名（管理者）
// const DB_PASS = ""; //データベースに入るためのパスワード（初期は空）


// [処理]: 外部の設定ファイルから「住所・名前・ユーザー・パスワード」を読み込む
// [意味]: config.php が「今いる場所（ローカルかサーバーか）」を自動判別。
require_once 'config.php';



try{
   //PDO（PHP Date Objects)という仕組みでDBに接続
   //PHPという職人がMySQLの倉庫の扉を開けに行く作業
   $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
   
   $options =[
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
   ];

   $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
//  成功した証としてこの$pdoをいう変数を他の処理（SQL実行）などに渡せるように
// 画面に何もでなければ接続成功

}catch(PDOException $e){
    // 接続エラーの場合の対応
    // エラー理由を画面に表示し、処理を安全に止める
    die("データベース接続エラーです:" . $e ->getMessage());
}

// echo "接続成功しました！";