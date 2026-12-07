<?php
Flight::route('GET /', array('HomeController', 'index'));
Flight::route('GET /register', array('AuthController', 'showRegister'));
Flight::route('POST /register', array('AuthController', 'postRegister'));
Flight::route('POST /api/validate/register', array('AuthController', 'validateRegisterAjax'));
Flight::route('GET /login', array('AuthController', 'login'));
Flight::route('POST /login', array('AuthController', 'login'));
Flight::route('POST /logout', array('AuthController', 'logout'));
Flight::route('GET /forgot-password', array('AuthController', 'forgotPassword'));
Flight::route('POST /forgot-password', array('AuthController', 'forgotPassword'));
Flight::route('GET /reset-password/@token', array('AuthController', 'resetPassword'));
Flight::route('POST /reset-password/@token', array('AuthController', 'resetPassword'));

Flight::route('GET /books', array('BookController', 'index'));
Flight::route('GET /books/@id', array('BookController', 'show'));
Flight::route('POST /books/@id/loan', array('BookController', 'requestLoan'));
Flight::route('GET /admin/books/new', array('BookController', 'form'));
Flight::route('POST /admin/books/new', array('BookController', 'form'));
Flight::route('GET /admin/books/@id/edit', array('BookController', 'form'));
Flight::route('POST /admin/books/@id/edit', array('BookController', 'form'));
Flight::route('GET /admin/books/@id/delete', array('BookController', 'delete'));
Flight::route('POST /admin/books/@id/delete', array('BookController', 'delete'));
Flight::route('GET /admin/trash', array('BookController', 'trash'));
Flight::route('POST /admin/books/@id/restore', array('BookController', 'restore'));
Flight::route('GET /admin/books/@id/purge', array('BookController', 'purge'));
Flight::route('POST /admin/books/@id/purge', array('BookController', 'purge'));

Flight::route('GET /admin/categories', array('CategoryController', 'index'));
Flight::route('GET /admin/categories/new', array('CategoryController', 'form'));
Flight::route('POST /admin/categories/new', array('CategoryController', 'form'));
Flight::route('GET /admin/categories/@id/edit', array('CategoryController', 'form'));
Flight::route('POST /admin/categories/@id/edit', array('CategoryController', 'form'));
Flight::route('GET /admin/categories/@id/delete', array('CategoryController', 'delete'));
Flight::route('POST /admin/categories/@id/delete', array('CategoryController', 'delete'));

Flight::route('GET /my-loans', array('LoanController', 'mine'));
Flight::route('POST /loans/@id/cancel', array('LoanController', 'cancel'));
Flight::route('GET /admin/loans', array('LoanController', 'adminList'));
Flight::route('POST /admin/loans/@id/approve', array('LoanController', 'approve'));
Flight::route('POST /admin/loans/@id/refuse', array('LoanController', 'refuse'));
Flight::route('POST /admin/loans/@id/return', array('LoanController', 'markReturned'));

Flight::route('GET /admin/members', array('AdminController', 'members'));
Flight::route('GET /admin/dashboard', array('AdminController', 'dashboard'));
Flight::route('GET /admin/journal', array('AdminController', 'journal'));
Flight::route('GET /profile', array('ProfileController', 'index'));
Flight::route('POST /profile', array('ProfileController', 'index'));
