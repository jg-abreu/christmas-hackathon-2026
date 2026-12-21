# Especificação: Auditoria Noturna

O que vou construir no hackathon, o que entra e o que fica fora. O código começa depois que isto for aprovado. Escrevi esta especificação em 17/12; as mudanças posteriores estão marcadas como atualização e registradas em `decisions.md`.

## 1. Problema

Muita gente muda a rotina por medo de andar na rua à noite, e as mulheres mais do que todo mundo: numa pesquisa de 2026, 83% das mulheres disseram que evitam sair à noite ([Instituto Patrícia Galvão e Instituto Locomotiva, via Brasil de Fato](https://www.brasildefato.com.br/2026/09/16/violencia-muda-rotina-e-escolhas-de-98-das-mulheres-brasileiras/)). Parte desse medo vem da própria rua: um poste apagado, uma esquina sem visão, um ponto de ônibus sem ninguém por perto. Essa parte a prefeitura consegue consertar. Em Nova York, um experimento aleatório encontrou menos crimes graves noturnos onde a iluminação foi reforçada ([Chalfin et al., NBER w25798](https://www.nber.org/papers/w25798)).

Já existe um método para achar esses problemas: a auditoria de segurança das mulheres. O METRAC criou o método em Toronto, e a ONU-Habitat e a ONU Mulheres o espalharam ([ONU-Habitat](https://unhabitat.org/knowledge/publications/womens-safety-audit-what-works-and-where), [ONU Mulheres](https://www.unwomen.org/en/articles/explainer/how-to-make-a-city-safer-for-women-and-girls)). Um grupo caminha por um trecho à noite com um checklist e anota o que está errado. Só que é feito no papel, então o resultado raramente vira um pedido que a prefeitura consiga atender, e ninguém volta para conferir se algo mudou.

## 2. Para quem é

- Grupos que fazem a auditoria: coletivos de mulheres, associações de moradores, comunidades escolares.
- Os órgãos da prefeitura que recebem o pedido: iluminação pública, conservação, transportes.

## 3. Percurso principal (pronto até 20/12)

1. Criar a auditoria: trecho, dia e hora, número de pessoas. Sem nomes, sem conta.
2. Caminhar e marcar pontos: a localização do celular (ou uma referência escrita), uma categoria do checklist, a gravidade de 1 a 3 e uma descrição curta.
3. Concluir: o app mostra o estado de cada item do checklist ("Bom", "Atenção", "Crítico" ou "Não avaliado") e um relatório para imprimir. (Atualização de 21/12: antes havia uma nota de 0 a 10; veja `decisions.md`.)
4. Gerar o pedido: um texto pronto por órgão responsável (iluminação vai para a iluminação pública, e assim por diante). O grupo envia pelo canal da própria prefeitura.
5. Reauditoria: uma nova auditoria do mesmo trecho fica ligada à primeira, e o relatório mostra o antes e o depois de cada item.

Além disso, os pontos saem pelo Open311 GeoReport v2 (`services.json` e `requests.json`), para que qualquer sistema da prefeitura que fale esse padrão consiga lê-los.

Atualização de 21/12: as auditorias concluídas entram num painel público por bairro, e o projeto manda toda segunda um relatório por e-mail à prefeitura (durante a avaliação, para um endereço de teste).

## 4. Checklist

Baseado nos itens da auditoria de segurança das mulheres da ONU-Habitat: iluminação, visibilidade (linhas de visão, esconderijos), movimento de pessoas, pedir ajuda, sinalização, transporte, conservação. Fica num arquivo de configuração, com cada item apontando para o órgão responsável. Outra cidade ou grupo pode mudar sem mexer no código. (Atualização: o arquivo é `config/checklist.php`, e o checklist hoje tem oito itens, com calçada e assédio.)

## 5. Dados

- Nenhum dado pessoal. Sem conta, sem nome, sem foto, sem rota guardada, só os pontos que o grupo decide marcar.
- As descrições passam por validação: o que parecer CPF, telefone ou placa é recusado, com uma mensagem dizendo por quê.
- Os dados de demonstração são inventados e identificados assim no app e na documentação. Não vou apresentá-los como uma auditoria real.
- Se der, faço uma auditoria real na minha rua, em grupo, registrando só lugares.

## 6. Formato e stack

- App web pensado primeiro para o celular, porque a auditoria acontece na rua, com o celular na mão.
- PHP 8.4, Laravel 13, Blade (páginas geradas no servidor, sem front-end separado), MySQL em produção e SQLite no desenvolvimento e nos testes.
- Comecei em Java 21 com Spring Boot 3 em 17/12 e passei para Laravel em 18/12, quando descobri que o meu plano na HostGator é de hospedagem compartilhada, sem Java (veja `decisions.md`). Vou declarar no README as bibliotecas, templates e a IA que usei.

## 7. Hospedagem

O "Plano P" compartilhado da HostGator, com cPanel: PHP, MySQL e AutoSSL. O app roda no endereço temporário do plano (`*.meusitehostgator.com.br`), que já tem HTTPS, e o navegador só libera a localização em HTTPS. Um workflow do GitHub Actions monta o app com as dependências, envia por SSH e roda as migrations: o código vai para `~/auditoria` e a pasta `public/` vai para `public_html`.

Atualização de 19/12: o proxy da HostGator para o endereço temporário nunca chegava ao servidor, então o domínio principal do plano passou a ser `auditoria.joaoabreu.dev`, ainda hospedado no mesmo plano da HostGator (veja `decisions.md`).

Atualização de 20/12: o deploy agora roda sozinho quando o CI passa na main, em vez de à mão.

## 8. Como saber se ajuda

- O estado de cada item antes e depois no mesmo trecho, depois de uma reauditoria.
- Quantos pedidos foram gerados e, quando o grupo informar, quantos tiveram resposta.

É isso que um grupo acompanharia depois do evento. Não vou dizer que alguém usou de verdade durante o hackathon.

## 9. O que fica fora

- Fotos (podem mostrar rostos e placas).
- Login, contas, perfis.
- Enviar o pedido à prefeitura automaticamente. (Atualização de 21/12: o 1746 exige login gov.br, então o projeto passou a mandar um relatório semanal por e-mail; veja `decisions.md`.)
- Dados de crime ou mapa do crime.
- Um mapa elaborado. No máximo uma visualização simples com Leaflet, e só se der tempo.
- App nativo, funções de IA, notificações.

## 10. Riscos

| Risco | O que vou fazer |
| --- | --- |
| A localização precisa de HTTPS | Caddy + Let's Encrypt em `auditoria.joaoabreu.dev` no dia 3; se falhar, a pessoa escreve uma referência |
| Alguém escreve dado pessoal na descrição | Validar as descrições e mostrar um aviso |
| Alguém caminha sozinho à noite por causa do app | O app e a documentação dizem que a auditoria é feita em grupo, como manda o método |
| Tempo: sozinho, 4 dias | Percurso principal primeiro; Open311 e reauditoria só depois dos passos 1 a 4 funcionarem |

## 11. Cronograma

| Dia | Meta |
| --- | --- |
| 17/12 | Especificação aprovada, esqueleto do projeto, arquivo do checklist, modelo de dados |
| 18/12 | Auditoria e pontos, avaliação, relatório |
| 19/12 | Texto do pedido, comparação da reauditoria, deploy na VPS com HTTPS |
| 20/12 | Open311, dados de demonstração, correções, auditoria real se der |
| 21/12 | README, as quatro respostas, bibliografia, pitch, checklist final, submissão |
