# Auditoria Noturna

App web para o celular que aplica a auditoria de segurança das mulheres: um grupo caminha por um trecho à noite, marca o que dá medo e sai com um pedido pronto para cada órgão da prefeitura.

**No ar:** https://auditoria.joaoabreu.dev · **Stack:** PHP 8.4 · Laravel 13 · MySQL

**Hackathon de Natal — Papo de Dev RJ · 2026**  
**Tema:** Segurança Pública  
**Resultado:** 2º lugar 🥈  
**Participante:** João Abreu  
**Área de atuação:** Back-end  
**Formato da entrega:** Aplicação web  
**Pitch:** https://youtu.be/HI_fJta46dA (vídeo de até 1min30)  
**Perfil para divulgação em caso de premiação:** https://joaoabreu.dev

## Sumário

- [O que faz](#o-que-faz)
- [Como rodar](#como-rodar)
- [Como foi feito](#como-foi-feito)
- [O que quebrou e o que aprendi](#o-que-quebrou-e-o-que-aprendi)
- [Testes](#testes)
- [Limitações e próximos passos](#limitações-e-próximos-passos)

## O que faz

Muita mulher muda a rotina por medo da rua à noite. Numa pesquisa de 2026, 83% disseram que evitam sair à noite e 69% mudam o caminho de sempre ([B1](docs/perguntas-projeto.md#b1--segurança-das-mulheres-percepção-da-sociedade-brasileira-sobre-violência)). Parte desse medo vem de coisas que a prefeitura consegue consertar: um trecho escuro, um ponto de ônibus sem ninguém por perto, um muro que esconde o que vem depois.

A Auditoria Noturna é um app web, feito para o celular, que aplica a auditoria de segurança das mulheres. O método foi criado pelo METRAC em Toronto, em 1989, e documentado e espalhado pela ONU-Habitat ([B3](docs/perguntas-projeto.md#b3--womens-safety-audits-what-works-and-where)). Um grupo caminha por um trecho à noite, ou alguém registra o caminho que já faz para casa, e marca o que dá medo. O app transforma essas marcações num estado para cada item do checklist (Bom, Atenção ou Crítico), num relatório e num pedido pronto para cada órgão da prefeitura que pode resolver. Ao concluir, a auditoria entra no painel público do bairro e, toda segunda-feira, o projeto manda por e-mail um relatório com tudo o que continua aberto, separado por órgão e por bairro. No mês seguinte, o grupo refaz a caminhada e o relatório mostra o antes e o depois.

O que eu entreguei: o percurso inteiro, da criação da auditoria até a comparação com a reauditoria e o relatório semanal, além de proteção contra abuso, um feed Open311 GeoReport v2 para sistemas da prefeitura, mapa, um exemplo fictício para quem avalia, backup diário e deploy por SSH na HostGator.

As quatro respostas (motivação, impacto social, funcionamento e pitch) e a bibliografia estão em [docs/perguntas-projeto.md](docs/perguntas-projeto.md).

### Funcionalidades e resultados

- **Criar uma auditoria** sem conta e sem nomes: o endereço do trecho (com sugestões de ruas do Rio enquanto você digita, e o número que você escreveu vai junto), o bairro (preenchido sozinho quando você escolhe a rua), o dia e a hora, e se é uma caminhada em grupo ou o seu próprio trajeto.
- Se a rua já tem uma auditoria publicada, o formulário avisa e oferece comparar a nova caminhada com ela. O nome não precisa ser exato: "henrique costa" encontra "Rua Professor Henrique Costa".
- **Marcar durante a caminhada**, uma pergunta por tela, porque é usado no celular, à noite, andando: o problema, a gravidade de 1 a 3, onde fica (a localização do celular ou uma referência escrita, basta uma das duas) e uma descrição opcional.
- O texto livre recusa o que parece dado pessoal: CPF, telefone, e-mail, placa, perfil de rede social, nome de pessoa, ofensas e, na descrição, horários ("às 22h"), que mostram a rotina de quem passa ali. O app explica o motivo.
- **Concluir**: antes de fechar, o grupo responde uma pergunta para cada item que ninguém marcou (na iluminação: "Bem iluminado", "Escuro em alguns trechos", "Escuro" ou "Não sei dizer"). Assim, uma rua que o grupo achou escura aparece como crítica mesmo sem marcação.
- **Relatório**: cada item aparece como "Bom", "Atenção", "Crítico" ou "Não avaliado", com mapa dos pontos, versão para imprimir e um pedido por órgão da prefeitura (Rioluz, Conservação, SMTR, Subprefeitura, Ordem Pública). No fim há uma caixa opcional para copiar os pedidos e abrir no 1746.
- **Reauditoria**: "Refazer esta auditoria" começa uma nova caminhada no mesmo trecho, e o relatório mostra o antes e o depois por item, o que apareceu de novo e o que não foi encontrado desta vez. Marcações vistas por mais de uma auditoria ganham a etiqueta "confirmado".
- **Painel por bairro** (`/painel`): para cada bairro, as ruas auditadas, os itens críticos e as marcações abertas, com há quantos dias cada uma está aberta. A mesma rua escrita de jeitos diferentes ("R. das Acácias" e "Rua das Acácias") conta como uma só.
- **Relatório da semana** (`/relatorios`): toda segunda às 9h o servidor manda um e-mail com as auditorias novas da semana e tudo o que continua aberto, por órgão e por bairro. Cada semana enviada fica registrada para não sair duas vezes. Durante a avaliação do hackathon, ele vai só para um e-mail de teste meu, e o app avisa isso nas telas de conclusão e de relatório.
- Concluir a auditoria ("Concluir e mandar") já a coloca no painel e no relatório da semana. O grupo pode tirar a auditoria do painel depois.
- Os pontos publicados saem em Open311 GeoReport v2 (JSON, só leitura), com as coordenadas arredondadas em cerca de 100 m.
- **Proteção contra relatos falsos**: um link secreto de edição por auditoria, limite de uso por visitante, um campo escondido que só robôs preenchem e limites de plausibilidade (100 marcações, data nos últimos 30 dias, pontos a até 2 km um do outro).
- Sem registro de crime: as telas de marcação e de relatório mostram botões para ligar para o 190, o 180 e o Disque Denúncia ([B9 a B11](docs/perguntas-projeto.md#b9--denunciar-e-buscar-ajuda-a-vítimas-de-violência-contra-mulheres-ligue-180)).
- Um exemplo fictício ("Exemplo", no topo da página) para quem avalia ver um relatório completo sem caminhar.
- Backup diário do banco no servidor.

| Início | Nova auditoria | Marcação | Relatório |
| --- | --- | --- | --- |
| ![Página inicial](docs/imagens/01-inicio.png) | ![Formulário de nova auditoria com sugestão de ruas](docs/imagens/02-nova-auditoria.png) | ![Auditoria em andamento, uma pergunta por tela](docs/imagens/03-marcacao.png) | ![Relatório com o estado de cada item e os pedidos](docs/imagens/04-relatorio.png) |

| Painel por bairro | Um bairro | Relatório da semana | Concluir e mandar |
| --- | --- | --- | --- |
| ![Painel com um cartão por bairro](docs/imagens/10-painel.png) | ![As ruas e as marcações abertas de um bairro](docs/imagens/11-painel-bairro.png) | ![O relatório da semana separado por órgão](docs/imagens/12-relatorio-da-semana.png) | ![A última etapa, que manda a auditoria para o relatório da semana](docs/imagens/13-concluir-e-mandar.png) |

Todos os prints usam dados fictícios. Há mais em [docs/imagens](docs/imagens).

## Como rodar

Precisa de PHP 8.3 ou mais novo com as extensões `pdo_sqlite`, `mbstring` e `intl`, e do Composer.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# opcional: o exemplo fictício do botão "Exemplo"
# antes, coloque APP_DEMO=true no .env, senão o comando não faz nada
php artisan demo:load

php artisan serve
```

Depois abra http://localhost:8000. A localização do celular só funciona em HTTPS ou em localhost; sem ela, a marcação usa a referência escrita. O botão "Exemplo" só aparece com `APP_DEMO=true` e depois de rodar `php artisan demo:load`. No servidor, o deploy roda esse comando.

### Acesso à entrega

**Aplicação na HostGator:** https://auditoria.joaoabreu.dev  
**Código-fonte:** https://github.com/jg-abreu/christmas-hackathon-2026

### Percurso para avaliação

1. Abra o site e toque em **"Exemplo"**, no topo. É uma rua fictícia com uma auditoria e uma reauditoria um mês depois, e a faixa no alto avisa que os dados são inventados. Role o relatório: o estado de cada item, o antes e o depois, os pedidos para cada órgão e os problemas que apareceram de novo.
2. Volte ao início e toque em **"Começar uma auditoria"**. Escolha "Em grupo" ou "No meu trajeto", escreva um endereço e um bairro inventados e toque em **"Começar"**. O navegador guarda o acesso à auditoria, e o link para outras pessoas marcarem junto fica em "Convidar o grupo para marcar junto".
3. Faça três ou quatro marcações. Se o navegador não compartilhar a localização, escreva uma referência como "em frente ao nº 100". Tente uma descrição com um telefone ou com "às 22h": o app recusa e diz por quê.
4. Toque em **"Concluir auditoria"**, responda as perguntas e toque em **"Concluir e mandar"**. Abre o relatório com os pedidos, e a auditoria já entra no painel e no relatório desta semana.
5. Abra **Painel**, no topo: o seu bairro e o bairro fictício estão lá. Depois abra **Relatórios** para ver o relatório enviado à prefeitura na segunda (o exemplo está na semana de 14/12).
6. Abra `/open311/v2/requests.json` para ver os pontos publicados como um sistema da prefeitura leria, e `/open311/v2/services.json` para as categorias.
7. No relatório concluído, toque em "Refazer esta auditoria" para começar uma reauditoria do mesmo trecho.

Tudo o que você criar é dado de teste. O exemplo do passo 1 é o único dado que vem com o app, e é fictício.

### Configuração e variáveis de ambiente

Todas as variáveis estão listadas, com a finalidade de cada uma, no [.env.example](.env.example). Não há credenciais reais no repositório: o `.env` existe só no servidor.

| Variável | Obrigatória | Para que serve |
| --- | --- | --- |
| `APP_KEY` | sim | Criptografa os cookies e é a chave do limite de uso. Gere com `php artisan key:generate`. |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | sim | Em produção: `production`, `false` e o endereço com `https://`. |
| `DB_*` | em produção | O banco MySQL e o usuário criados no cPanel. Localmente, o SQLite não precisa de configuração. |
| `APP_DEMO` | não | `true` liga o exemplo fictício. Padrão `false`. |
| `LIMIT_AUDITS_PER_HOUR`, `LIMIT_WRITES_PER_MINUTE` | não | Limites de uso por visitante. Padrões 10 e 30. |
| `LIMIT_STREET_SEARCHES_PER_MINUTE` | não | Buscas de rua por visitante. Padrão 60. |
| `PHOTON_URL`, `PHOTON_BBOX`, `PHOTON_CITY` | não | De onde vêm as sugestões de rua e a área em que ficam. Padrões: o servidor público do Photon, uma área em volta da cidade do Rio e `Rio de Janeiro`. |
| `PHOTON_CONNECT_TIMEOUT`, `PHOTON_TIMEOUT` | não | Segundos para conectar (com DNS) e para receber a resposta. Padrões 2 e 3. Depois de uma falha, o app deixa o Photon de lado por um minuto. |
| `WEEKLY_REPORT_TO` | não | Endereços, separados por vírgula, que recebem o relatório da semana. Vazio, nada é enviado. Durante a avaliação é só um e-mail de teste meu. |
| `MAIL_*` | para o relatório da semana | SMTP da caixa do cPanel que envia o relatório. Localmente, `MAIL_MAILER=log` grava o e-mail no log. |
| `TRUSTED_PROXIES` | não | Faixas de proxy autorizadas a mandar `X-Forwarded-For`. Vazio, não confia em nenhum. |

O limite de uso guarda um hash do IP feito com a `APP_KEY`, e nenhum IP fica salvo com a auditoria. Se o site estiver atrás de um proxy que não está em `TRUSTED_PROXIES`, todos os visitantes aparecem com o IP do proxy e dividem o mesmo limite.

## Como foi feito

### Tecnologias utilizadas

- PHP 8.4 e Laravel 13 (páginas Blade geradas no servidor, sem front-end separado)
- MySQL em produção, SQLite no desenvolvimento e nos testes
- PHPUnit 12: 179 testes, rodados pelo GitHub Actions em SQLite e em MySQL 8
- Leaflet 1.9.4 com mapas do OpenStreetMap
- Sugestão de ruas pelo Photon, da komoot (dados do OpenStreetMap, licença ODbL), consultado pelo servidor
- GitHub Actions para o CI e para o deploy por SSH
- Hospedagem compartilhada da HostGator ("Plano P", cPanel)

### Uso de IA, bibliotecas e templates

O regulamento permite IA, bibliotecas e templates desde que declarados. Então:

- **IA:** fiz o projeto com o Claude Code (modelo Claude, da Anthropic) como par de programação. O Claude propôs uma lista de ideias e eu escolhi esta. Eu defini o escopo e tomei as decisões registradas em [docs/decisions.md](docs/decisions.md): o que entra e o que fica fora, a troca de stack, a privacidade, as regras contra abuso, cada ajuste depois dos testes com usuários simulados. O Claude escreveu a maior parte do código, dos testes e os primeiros rascunhos dos documentos. Revisei e aprovei cada pull request, e os commits estão no meu nome.
- **Testes de usabilidade simulados:** usei o Claude para simular 8 rodadas de teste com personas fictícias (idades, profissões e motivações diferentes; a última com 20 personas). Elas usaram o app numa cópia local, e cada rodada virou correções registradas no decisions.md. São simulações, não pessoas reais.
- **Template:** o app começou do esqueleto oficial de aplicação do Laravel 13.
- **Bibliotecas:** Laravel e seus pacotes padrão (veja o [composer.json](composer.json)), e o Leaflet, copiado em `public/vendor/leaflet`.
- **Fonte:** Inter Tight, de The Inter Project Authors, sob a SIL Open Font License ([public/fonts/OFL.txt](public/fonts/OFL.txt)), servida de `public/fonts`.
- Nada aqui vem de um projeto meu anterior a 16/12. Comecei em 17/12 em Spring Boot e passei para Laravel em 18/12 (está no registro de decisões).

### Organização do projeto

```text
README.md
docs/
  perguntas-projeto.md   as quatro respostas e a bibliografia
  decisions.md           cada decisão, com data e motivo
  spec.md                a especificação que escrevi antes do código
  imagens/               prints (dados fictícios)
app/                     controllers, models, lógica dos relatórios (Reports/), utilitários (Support/)
config/checklist.php     o checklist da auditoria e os órgãos da prefeitura
resources/views/         páginas Blade
routes/web.php           páginas e endpoints Open311
tests/                   testes PHPUnit
.github/                 CI, workflow de deploy e o script de release
```

O código e as mensagens de commit estão em inglês. A interface e a documentação estão em português, menos o registro de decisões, que fui escrevendo em inglês durante o desenvolvimento.

### Deploy na HostGator

A conta é uma hospedagem compartilhada com cPanel, então não tem Docker, mas tem SSH na porta 2222. O [workflow de deploy](.github/workflows/deploy.yml) roda sozinho quando o CI passa na main, então todo PR aprovado vai para o ar, e também dá para rodar à mão. Ele instala as dependências sem os pacotes de desenvolvimento, manda o app para `~/auditoria` e a pasta `public/` para `~/public_html` por SSH, e roda o [release.sh](.github/scripts/release.sh) no servidor: migrations, `optimize`, os dados do exemplo e os cron jobs. O `.env` e o `storage/` ficam onde estão entre um deploy e outro.

Ele precisa destes secrets no repositório: `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_KEY` (a parte privada de uma chave feita só para deploy, com a parte pública autorizada no cPanel em SSH Access) e `SSH_KNOWN_HOSTS` (a saída de `ssh-keyscan -p 2222 <host>`). O `php` do servidor é o 8.3, então o workflow chama o PHP 8.4 do cPanel em `/opt/cpanel/ea-php84/root/usr/bin/php`. A variável `PHP_BIN` do repositório troca esse caminho.

Uma vez só, no servidor: crie o banco e o usuário MySQL no cPanel e depois o `~/auditoria/.env` a partir do `.env.example`, com os dados do MySQL e uma `APP_KEY`. O workflow para se esse arquivo não existir.

### Backup

`php artisan backup:database` grava um dump SQL compactado em `storage/app/backups/` e guarda os 7 últimos. É PHP puro, sem `mysqldump`, para funcionar em hospedagem compartilhada. O deploy instala um cron que roda todo dia às 4h, hora do servidor. Para restaurar, importe o arquivo no phpMyAdmin ou rode `gunzip -c backup-....sql.gz | mysql <banco>`.

### Relatório da semana

`php artisan reports:weekly` mostra o relatório da última semana completa (segunda a domingo, horário de Brasília), e `--week=2026-51` escolhe outra. Com `--send`, ele manda o e-mail para `WEEKLY_REPORT_TO` e registra a semana na tabela `weekly_reports`, para não sair duas vezes. O deploy instala um cron que roda `--send` de hora em hora: o relatório sai na segunda a partir das 9h, e se der erro a hora seguinte tenta de novo. Uma semana sem auditoria nova não manda e-mail. Os mesmos relatórios ficam públicos em `/relatorios`.

### Open311

As auditorias publicadas podem ser lidas pelo [Open311 GeoReport v2](https://wiki.open311.org/GeoReport_v2/), só em JSON:

- `GET /open311/v2/services.json`: um serviço por categoria do checklist
- `GET /open311/v2/requests.json`: os pontos das auditorias publicadas, com filtro por `service_code`, `service_request_id`, `status`, `start_date` e `end_date`
- `GET /open311/v2/requests/{id}.json`: um ponto

As coordenadas são arredondadas em três casas decimais, e as descrições e referências escritas ficam de fora. Todo ponto tem o status `open`, porque o app não tem como saber quando a prefeitura consertou.

### Adaptar o checklist para outra cidade

As categorias, as perguntas e o órgão de cada uma ficam em [config/checklist.php](config/checklist.php). Basta editar esse arquivo para usar o app em outra cidade ou com outro grupo.

### Versão entregue

**Identificação da versão:** a tag `submission`, https://github.com/jg-abreu/christmas-hackathon-2026/tree/submission (o link do mesmo commit vai no e-mail de submissão).

Esse commit é o que rodou na HostGator durante a avaliação. Depois do e-mail, não alterei o código, o site nem estes documentos até a divulgação do resultado, em 25/12/2026.

Depois do resultado, atualizei este README e o [docs/perguntas-projeto.md](docs/perguntas-projeto.md) para incluir a colocação e corrigir uma informação: os dois diziam que o app não tinha sido testado na rua, e eu testei antes da entrega. A tag `submission` continua com os textos que foram avaliados.

## O que quebrou e o que aprendi

| Problema | Causa | Correção | Lição |
| --- | --- | --- | --- |
| O primeiro deploy terminava sem erro, mas o site não mudava | As aspas simples dentro do comando fechavam cedo o texto passado ao `ssh`, e o resto do release rodava na máquina do GitHub, não no servidor | O workflow manda o pacote para o servidor e roda lá o `release.sh` | Comando longo por SSH vai num script, não entre aspas |
| Depois de um deploy, o site perdeu o PHP 8.4 | O deploy trocou o `.htaccess` em que o cPanel grava qual PHP usar | O workflow copia esse bloco do arquivo antigo para o novo antes da troca | Em hospedagem compartilhada, parte da configuração mora em arquivos que o deploy sobrescreve |
| Em produção, o CSS, os links e os formulários saíam com `http://` | A HostGator atende em HTTPS, mas fala com o Apache em HTTP, e o Laravel montava as URLs pelo que via | Produção força `https` e marca o cookie de edição como Secure, sem confiar nos cabeçalhos de proxy, que deixariam qualquer um falsificar o próprio IP | Atrás de um proxy, o app não enxerga o endereço que o visitante usou |
| A sugestão de ruas travava o formulário por uns 20 segundos | O limite de 3 s não cobria a resolução de DNS, e um DNS quebrado segurava a requisição | 2 s para conectar (com DNS), 3 s no total, e depois de uma falha o servidor deixa o Photon de lado por um minuto | Um timeout precisa cobrir todas as etapas da chamada |

## Testes

Os testes usam um banco SQLite em memória:

```sh
php artisan test
```

São 179 testes em PHPUnit 12, rodados pelo GitHub Actions em SQLite e em MySQL 8.

## Limitações e próximos passos

- O app não consegue abrir chamados no 1746 sozinho, porque isso exige login gov.br. Por isso o grupo pode copiar os pedidos para o 1746, e o projeto manda um e-mail semanal à prefeitura. Durante a avaliação esse e-mail vai para um endereço de teste meu; mandar para um endereço real depende de a prefeitura aceitar receber.
- Uma auditoria publicada antes do campo "Bairro" existir não tem bairro, então fica fora do painel e do relatório da semana.
- O estado de cada item é uma regra minha ("Crítico" quando o grupo deu a pior resposta ou alguém marcou "Evito passar", "Atenção" para a resposta do meio ou qualquer outra marcação). Não há nota geral de propósito: uma rua escura e uma calçada quebrada não se compensam, e um número como 6,8 parece mais preciso do que a impressão de poucas pessoas numa noite. A regra serve para comparar o mesmo trecho ao longo do tempo, não bairros diferentes, e ainda não foi validada com grupos reais.
- O órgão de cada pedido é decidido pela categoria escolhida, não pelo texto. Uma falta de ronda marcada em "Transporte" vai para a SMTR, e a prefeitura precisa repassar.
- Se dois grupos auditarem o mesmo trecho ao mesmo tempo, o painel mostra só a auditoria mais recente. A outra continua no próprio relatório e no e-mail da semana.
- A reauditoria não sabe se um problema foi consertado, só se o grupo marcou de novo.
- Os órgãos e canais padrão são os do Rio. Outra cidade precisa editar `config/checklist.php`.
- Testei o app numa rua de verdade antes da entrega, mas ele ainda precisa ser usado por mais gente. O exemplo e os prints usam dados fictícios, e as 8 rodadas de teste de usabilidade foram simuladas.
- A localização só funciona em HTTPS, e o mapa depende dos servidores do OpenStreetMap.
- A sugestão de ruas usa o servidor público do Photon, feito para uso ocasional e sem garantia de disponibilidade. As respostas ficam em cache por um dia. Se o Photon estiver lento ou fora, o app desiste em até 3 segundos, deixa ele de lado por um minuto e o campo vira texto comum. Com mais uso, eu rodaria uma instância própria.

Depois do hackathon, quero fazer auditorias reais com uma associação de moradores ou um coletivo de mulheres, escrever um guia curto para fazer a caminhada com segurança, juntar no painel os trechos diferentes da mesma rua e conversar com a prefeitura sobre ler o feed Open311.

## Documentação complementar

Consulte o documento de [entendimento do projeto](docs/perguntas-projeto.md), com as respostas às quatro perguntas obrigatórias (motivação, impacto social, funcionamento e pitch), além da bibliografia com as fontes que fundamentam as informações apresentadas.

---
[João Abreu](https://joaoabreu.dev) · Back-end · Java · Spring Boot
