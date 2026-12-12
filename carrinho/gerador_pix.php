<?php
/**
 * Gerador Oficial de Código PIX (EMVCo BR Code / Padrão Banco Central do Brasil)
 * Compatível com Banco Inter e todos os bancos participantes do Pix.
 */

class GeradorPix {

  /**
   * Remove acentos e caracteres especiais para compatibilidade com o padrão EMVCo
   */
  public static function limparTexto($texto) {
    $texto = preg_replace(
      [
        '/[áàãâä]/u', '/[éèêë]/u', '/[íìîï]/u', '/[óòõôö]/u', '/[úùûü]/u', '/[ç]/u', '/[ñ]/u',
        '/[ÁÀÃÂÄ]/u', '/[ÉÈÊË]/u', '/[ÍÌÎÏ]/u', '/[ÓÒÕÔÖ]/u', '/[ÚÙÛÜ]/u', '/[Ç]/u', '/[Ñ]/u'
      ],
      [
        'a', 'e', 'i', 'o', 'u', 'c', 'n',
        'A', 'E', 'I', 'O', 'U', 'C', 'N'
      ],
      $texto
    );

    return strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', $texto));
  }

  /**
   * Monta uma tag TLV (ID + Tamanho 2 dígitos + Valor)
   */
  private static function formatarCampo($id, $valor) {
    $tamanho = str_pad(strlen($valor), 2, '0', STR_PAD_LEFT);
    return $id . $tamanho . $valor;
  }

  /**
   * Calcula o CRC16-CCITT (Polinômio 0x1021, valor inicial 0xFFFF)
   */
  public static function calcularCrc16($payload) {
    $polinomio = 0x1021;
    $resultado = 0xFFFF;
    $length = strlen($payload);

    for ($i = 0; $i < $length; $i++) {
      $resultado ^= (ord($payload[$i]) << 8);

      for ($j = 0; $j < 8; $j++) {
        if (($resultado & 0x8000) !== 0) {
          $resultado = (($resultado << 1) ^ $polinomio) & 0xFFFF;
        } else {
          $resultado = ($resultado << 1) & 0xFFFF;
        }
      }
    }

    return strtoupper(str_pad(dechex($resultado), 4, '0', STR_PAD_LEFT));
  }

  /**
   * Gera a string completa "Pix Copia e Cola" com o valor e dados da conta
   *
   * @param string $chave Chave Pix (CPF, CNPJ, e-mail, celular ou chave aleatória)
   * @param string $nome Nome do beneficiário (até 25 caracteres)
   * @param string $cidade Cidade do beneficiário (até 15 caracteres)
   * @param float $valor Valor da cobrança (ex: 12.50)
   * @param string $txid Identificador da transação (opcional, padrão '***')
   * @return string Código Pix Copia e Cola oficial
   */
  public static function gerarPayload($chave, $nome, $cidade, $valor, $txid = '***') {
    $chave = trim($chave);
    $nome = substr(self::limparTexto($nome), 0, 25);
    $cidade = substr(self::limparTexto($cidade), 0, 15);
    $txid = preg_replace('/[^A-Za-z0-9]/', '', $txid);

    if (empty($txid)) {
      $txid = '***';
    } else {
      $txid = substr($txid, 0, 25);
    }

    // Subcampo 00 (GUI) + Subcampo 01 (Chave Pix)
    $campoContaGui = self::formatarCampo('00', 'br.gov.bcb.pix');
    $campoContaChave = self::formatarCampo('01', $chave);
    $merchantAccountInformation = self::formatarCampo('26', $campoContaGui . $campoContaChave);

    // Campo 62: Additional Data Field (txid)
    $campoTxid = self::formatarCampo('05', $txid);
    $additionalDataField = self::formatarCampo('62', $campoTxid);

    // Monta a base do payload
    $payload = self::formatarCampo('00', '01')
      . $merchantAccountInformation
      . self::formatarCampo('52', '0000')
      . self::formatarCampo('53', '986');

    if ($valor > 0) {
      $valorFormatado = number_format($valor, 2, '.', '');
      $payload .= self::formatarCampo('54', $valorFormatado);
    }

    $payload .= self::formatarCampo('58', 'BR')
      . self::formatarCampo('59', $nome)
      . self::formatarCampo('60', $cidade)
      . $additionalDataField
      . '6304';

    $crc16 = self::calcularCrc16($payload);

    return $payload . $crc16;
  }
}
