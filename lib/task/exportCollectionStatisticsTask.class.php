<?php

class exportCollectionStatisticsTask extends sfBaseTask {


    protected function configure() {
      $this->addArguments(array(
          new sfCommandArgument('year', sfCommandArgument::REQUIRED, 'Year'),
        ));

        $this->addOptions(array(
            new sfCommandOption('application', null, sfCommandOption::PARAMETER_REQUIRED, 'The application name', 'intranet'),
            new sfCommandOption('env', null, sfCommandOption::PARAMETER_REQUIRED, 'The environment', 'dev'),
            new sfCommandOption('connection', null, sfCommandOption::PARAMETER_REQUIRED, 'The connection name', 'doctrine'),
        ));

        $this->namespace = 'export';
        $this->name = 'collections-statistics';
        $this->briefDescription = '';
        $this->detailedDescription = <<<EOF
La tâche [export:collections-statistics|INFO] exporte les chiffres pour controler le commercial activity.

  [php symfony export:collections-statistics|INFO]
EOF;
    }

    protected function execute($arguments = array(), $options = array()) {
        $databaseManager = new sfDatabaseManager($this->configuration);
        $connection = $databaseManager->getDatabase($options['connection'])->getConnection();

        $collections = CollectionTable::getInstance()->getByYear($arguments['year']);
        echo "ID;CA com;COM com;CA livr;COM livr;CA cal;COM calc;CA activity;COM activity\n";
        foreach ($collections as $collection) {
          $hasLivr = false;
          $ca = 0;
          $com = 0;
          $caCom = 0;
          $comCom = 0;
          $caLivr = 0;
          $comLivr = 0;
          $commercialActivity = $this->getCommercialActivity($collection);
          foreach($collection->getCollectionLivraisons() as $livraison) {
              $caLivr += $livraison->getTheoreticalMontantCA();
              $comLivr += $livraison->getTheoreticalMontantCommission();
              $ca += $livraison->getTheoreticalMontantCA();
              $com += $livraison->getTheoreticalMontantCommission();
              $hasLivr = true;
          }
          foreach($collection->getCollectionDetails() as $detail) {
               $caCom += $detail->getTheoreticalMontantCA();
               $comCom += $detail->getTheoreticalMontantCommission();
               if (!$hasLivr) {
                  $ca += $detail->getTheoreticalMontantCA();
                  $com += $detail->getTheoreticalMontantCommission();
               }
          }
          echo $collection->getId().";$caCom;$comCom;$caLivr;$comLivr;$ca;$com;".$commercialActivity['ca'].";".$commercialActivity['com']."\n";
        }
    }

    public function getCommercialActivity($collection) {
      $ca = 0;
      $com = 0;
      foreach($collection->getCollectionDetails() as $detail) {
         if ($commande = $detail->getCommande()) {
           if ($commande->isNew()) continue;
           $ca += $commande->getMontant();
           $com += $commande->getTotalFournisseur();
        }
      }
      if ($cc = $collection->getCreditCommande()) {
        if (in_array($cc->getStatut(), array('DEDUITE','EN_ATTENTE','PAYEE'))) {
          $ca += -1* $cc->getMontantTotal();
          $com += -1* $cc->getTotalFournisseur();
        }
      }
      return ['ca' => round($ca,2), 'com' => round($com,2)];
    }

}
