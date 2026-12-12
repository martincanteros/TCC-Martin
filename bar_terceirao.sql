-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Tempo de geração: 12/06/2026 às 17:50
-- Versão do servidor: 9.1.0
-- Versão do PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `bar_terceirao`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `administrador`
--

DROP TABLE IF EXISTS `administrador`;
CREATE TABLE IF NOT EXISTS `administrador` (
  `id_admin` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  PRIMARY KEY (`id_admin`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacao`
--

DROP TABLE IF EXISTS `avaliacao`;
CREATE TABLE IF NOT EXISTS `avaliacao` (
  `id_avaliacao` int NOT NULL AUTO_INCREMENT,
  `id_sugestao` int NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `tipo` enum('like','dislike','curtir') NOT NULL,
  `data_avaliacao` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_avaliacao`),
  KEY `id_sugestao` (`id_sugestao`)
) ENGINE=MyISAM AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Despejando dados para a tabela `avaliacao`
--

INSERT INTO `avaliacao` (`id_avaliacao`, `id_sugestao`, `usuario`, `tipo`, `data_avaliacao`) VALUES
(15, 22, '123', 'dislike', '2026-06-12 14:18:03'),
(4, 0, '123', 'curtir', '2026-06-12 13:42:41'),
(10, 23, '123', 'curtir', '2026-06-12 14:03:29'),
(14, 24, '123', 'dislike', '2026-06-12 14:03:33'),
(16, 23, '123', 'dislike', '2026-06-12 14:18:06'),
(17, 26, '123', 'like', '2026-06-12 14:18:09'),
(18, 23, '123', 'like', '2026-06-12 14:18:11'),
(22, 29, '2024317424', 'like', '2026-06-12 14:33:37'),
(20, 27, '2024317424', 'dislike', '2026-06-12 14:23:21'),
(21, 27, '2024317424', 'curtir', '2026-06-12 14:23:22');

-- --------------------------------------------------------

--
-- Estrutura para tabela `cadastro`
--

DROP TABLE IF EXISTS `cadastro`;
CREATE TABLE IF NOT EXISTS `cadastro` (
  `id_cadastro` int NOT NULL AUTO_INCREMENT,
  `matricula` varchar(20) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `turma` varchar(50) NOT NULL,
  `tipo_usuario` varchar(30) DEFAULT NULL,
  `tentativas_falhas` int DEFAULT '0',
  `ultimo_erro` datetime DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_cadastro`),
  UNIQUE KEY `matricula` (`matricula`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Despejando dados para a tabela `cadastro`
--

INSERT INTO `cadastro` (`id_cadastro`, `matricula`, `nome`, `senha`, `turma`, `tipo_usuario`, `tentativas_falhas`, `ultimo_erro`) VALUES
(3, '2024311135', 'Vitor Miralha Alves', '$2y$10$QKFis4IP8XnF.2toMrURvOCFEMfQsM4xjHHHo6ABZbBUOIiZlLUj6', '', NULL, 4, '2026-05-29 13:38:10'),
(4, '2024317424', 'Jose', '$2y$10$P95zudi1a3TxNEt3PqU0aeL/C2C79VzojDz2abRDD0tufEu9KTsne', '', NULL, 0, '2026-05-29 13:38:55'),
(5, '2024311242', 'octavio', '$2y$10$FZJVpMTewpRdzQKXPxkaK.SuQwmbb9DToL0syYj6CHy2oifTJ1fte', '', NULL, 0, '2026-05-29 14:19:16');

-- --------------------------------------------------------

--
-- Estrutura para tabela `encomenda`
--

DROP TABLE IF EXISTS `encomenda`;
CREATE TABLE IF NOT EXISTS `encomenda` (
  `id_encomenda` int NOT NULL AUTO_INCREMENT,
  `id_cadastro` int DEFAULT NULL,
  `data` datetime DEFAULT NULL,
  `hora` time DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL,
  `preco_total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_encomenda`),
  KEY `id_cadastro` (`id_cadastro`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `produto`
--

DROP TABLE IF EXISTS `produto`;
CREATE TABLE IF NOT EXISTS `produto` (
  `id_produto` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  `descricao` text,
  `imagem` varchar(255) DEFAULT NULL,
  `preco` decimal(10,2) NOT NULL,
  `quantidade` int NOT NULL,
  PRIMARY KEY (`id_produto`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `produto_encomenda`
--

DROP TABLE IF EXISTS `produto_encomenda`;
CREATE TABLE IF NOT EXISTS `produto_encomenda` (
  `id_produto_encomenda` int NOT NULL AUTO_INCREMENT,
  `id_encomenda` int DEFAULT NULL,
  `id_produto` int DEFAULT NULL,
  `quantidade` int DEFAULT NULL,
  `preco_total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_produto_encomenda`),
  KEY `id_encomenda` (`id_encomenda`),
  KEY `id_produto` (`id_produto`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `sugestao`
--

DROP TABLE IF EXISTS `sugestao`;
CREATE TABLE IF NOT EXISTS `sugestao` (
  `id_sugestao` int NOT NULL AUTO_INCREMENT,
  `id_cadastro` int DEFAULT NULL,
  `titulo` varchar(100) DEFAULT NULL,
  `descricao` text,
  `data` datetime DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL,
  `usuario` varchar(100) NOT NULL,
  `ideia` varchar(100) NOT NULL,
  `selecao` varchar(100) NOT NULL,
  `id_avaliacao` int DEFAULT NULL,
  `matricula` varchar(20) NOT NULL,
  PRIMARY KEY (`id_sugestao`),
  KEY `id_cadastro` (`id_cadastro`),
  KEY `id_avaliacao` (`id_avaliacao`),
  KEY `matricula` (`matricula`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Despejando dados para a tabela `sugestao`
--

INSERT INTO `sugestao` (`id_sugestao`, `id_cadastro`, `titulo`, `descricao`, `data`, `status`, `usuario`, `ideia`, `selecao`, `id_avaliacao`, `matricula`) VALUES
(24, NULL, NULL, NULL, NULL, NULL, '123', 'Pão Arabe', '1', NULL, ''),
(23, NULL, NULL, NULL, NULL, NULL, '123', 'Churrasco', '1', NULL, ''),
(22, NULL, NULL, NULL, NULL, NULL, '123', 'Espetinho', '1', NULL, ''),
(25, NULL, NULL, NULL, NULL, NULL, '123', '', '', NULL, ''),
(26, NULL, NULL, NULL, NULL, NULL, '123', 'articuno', '1', NULL, ''),
(27, NULL, NULL, NULL, NULL, NULL, '2024317424', 'Raichu', '1', NULL, ''),
(28, NULL, NULL, NULL, NULL, NULL, '2024317424', 'vn jr', '', NULL, ''),
(29, NULL, NULL, NULL, NULL, NULL, '2024317424', 'Espetinho', '1', NULL, ''),
(30, NULL, NULL, NULL, NULL, NULL, '2024317424', 'Espetinho', '0', NULL, '');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
