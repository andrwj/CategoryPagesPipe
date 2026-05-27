<?php

namespace MediaWiki\Extension\CategoryPagesPipe;

use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\Parser;
use MediaWiki\Title\Title;
use Wikimedia\Rdbms\IConnectionProvider;

class Hooks {
   public static function onParserFirstCallInit( Parser $parser ): void {
      $parser->setFunctionHook( 'categorypagespipe', [ self::class, 'renderCategoryPagesPipe' ] );
      $parser->setFunctionHook( 'prefixpagespipe', [ self::class, 'renderPrefixPagesPipe' ] );
   }

   public static function renderCategoryPagesPipe( Parser $parser, string $category = '', string $limit = '200' ) {
      $parser->incrementExpensiveFunctionCount();

      $category = trim( $category );
      $limitInt = max( 1, min( 1000, (int)$limit ) );

      if ( $category === '' ) {
         return '';
      }

      $services = MediaWikiServices::getInstance();
      $db = $services->getConnectionProvider()->getReplicaDatabase();

      $categoryTitle = Title::makeTitleSafe( NS_CATEGORY, $category );
      if ( !$categoryTitle ) {
         return '';
      }

      $res = $db->newSelectQueryBuilder()
         ->select( [ 'page_namespace', 'page_title' ] )
         ->from( 'categorylinks' )
         ->join( 'page', null, 'page_id = cl_from' )
         ->join( 'linktarget', null, 'cl_target_id = lt_id' )
         ->where( [
            'lt_namespace' => NS_CATEGORY,
            'lt_title' => $categoryTitle->getDBkey()
         ] )
         ->orderBy( [ 'page_namespace', 'page_title' ] )
         ->limit( $limitInt )
         ->caller( __METHOD__ )
         ->fetchResultSet();

      $titles = [];
      foreach ( $res as $row ) {
         $title = Title::makeTitle( (int)$row->page_namespace, $row->page_title );
         if ( $title ) {
            $titles[] = $title->getPrefixedText();
         }
      }

      return implode( ' | ', $titles );
   }

   public static function renderPrefixPagesPipe( Parser $parser, string $prefix = '', string $limit = '200', string $namespaceText = '' ) {
      $parser->incrementExpensiveFunctionCount();

      $prefix = trim( $prefix );
      $limitInt = max( 1, min( 1000, (int)$limit ) );

      if ( $prefix === '' ) {
         return '';
      }

      $services = MediaWikiServices::getInstance();
      $db = $services->getConnectionProvider()->getReplicaDatabase();
      $nsInfo = $services->getNamespaceInfo();

      $namespace = NS_MAIN;
      $prefixText = $prefix;

      if ( $namespaceText !== '' ) {
         $ns = $nsInfo->getCanonicalIndex( trim( $namespaceText ) );
         if ( $ns !== null ) {
            $namespace = $ns;
         }
      } else {
         $parts = explode( ':', $prefix, 2 );
         if ( count( $parts ) === 2 ) {
            $guessedNs = $nsInfo->getCanonicalIndex( $parts[0] );
            if ( $guessedNs !== null ) {
               $namespace = $guessedNs;
               $prefixText = $parts[1];
            }
         }
      }

      $prefixDbKey = str_replace( ' ', '_', $prefixText );

      $res = $db->newSelectQueryBuilder()
         ->select( [ 'page_namespace', 'page_title' ] )
         ->from( 'page' )
         ->where( [
            'page_namespace' => $namespace,
            $db->expr( 'page_title', $db->buildLike( $prefixDbKey, $db->anyString() ) )
         ] )
         ->orderBy( [ 'page_title' ] )
         ->limit( $limitInt )
         ->caller( __METHOD__ )
         ->fetchResultSet();

      $titles = [];
      foreach ( $res as $row ) {
         $title = Title::makeTitle( (int)$row->page_namespace, $row->page_title );
         if ( $title ) {
            $titles[] = $title->getPrefixedText();
         }
      }

      return implode( ' | ', $titles );
   }
}
