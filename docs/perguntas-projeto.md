# Entendimento do projeto — Auditoria Noturna

[← Apresentação do projeto](../README.md)

## 1. O que motivou você a fazer esse projeto?

Eu queria trabalhar numa parte da segurança pública que gente comum consegue mudar. A maioria dos projetos nesse tema parte de dados de crime, e eu mesmo pensei em um: um resumo mensal por delegacia com os dados abertos do ISP-RJ. Desisti porque esses dados são por área de delegacia e por mês, não por rua, então dizem pouco sobre onde colocar um poste. E um mapa do crime acaba apontando para os bairros mais pobres ([decisions.md](decisions.md), 17/12/2026).

O que me fez voltar ao assunto foi o medo mudando a vida das pessoas. Numa pesquisa de 2026 do Instituto Patrícia Galvão e do Instituto Locomotiva, 83% das brasileiras disseram que evitam sair à noite e 69% disseram que mudam o caminho de sempre por causa da violência. 42% disseram que não se sentem nada seguras em pontos de ônibus e estações (B1). É muita gente abrindo mão de um pedaço da cidade toda noite.

Parte desse medo vem da própria rua: um trecho escuro, um ponto de ônibus sem ninguém por perto, uma esquina que esconde o que vem depois. A prefeitura consegue consertar essas coisas, e consertar parece ajudar além da sensação. Em Nova York, um experimento aleatório que reforçou a iluminação em conjuntos habitacionais encontrou uma queda de pelo menos 36% nos crimes graves noturnos em áreas externas (B2).

Já existe um bom método para achar esses problemas. A auditoria de segurança das mulheres foi criada pelo METRAC em Toronto, em 1989: um grupo caminha por um trecho com um checklist, anota o que dá medo, e o resultado vai para quem pode mudar o lugar. A ONU-Habitat documentou o uso do método em cidades do mundo todo (B3), e a iniciativa Cidades Seguras da ONU Mulheres usa "caminhadas exploratórias" parecidas (B4). Mas tudo é feito no papel. O resultado raramente vira um pedido que um órgão da prefeitura consiga atender, e ninguém volta para conferir se algo mudou. Foi para essa lacuna que eu fiz o app.

## 2. Qual o impacto social do seu projeto?

**Para quem é.** Para quem faz a caminhada: coletivos de mulheres, associações de moradores, comunidades escolares, e também quem faz o mesmo caminho para casa toda noite e quer registrar ("No meu trajeto"). Do outro lado estão os órgãos da prefeitura que recebem os pedidos: iluminação pública, conservação e calçadas, transportes, subprefeitura e ordem pública.

**O que muda para essas pessoas.** Hoje, um grupo que faz uma caminhada de segurança termina com anotações no papel. Com o app, a mesma caminhada termina com:

- um estado para cada item (Bom, Atenção, Crítico), que torna concreto o "essa rua é ruim";
- um pedido para cada órgão responsável, pronto para colar no canal da prefeitura (no Rio, a Central 1746, que já tem serviços específicos, como o reparo de luminária apagada, B6);
- marcações com a etiqueta "confirmado" quando outra auditoria achou o mesmo problema, o que torna o pedido mais difícil de ignorar;
- uma reauditoria que mostra, item por item, se a situação melhorou;
- um lugar no painel público do bairro e no relatório que o projeto manda por e-mail à prefeitura toda segunda, sem que o grupo precise abrir chamado nenhum.

Tudo isso sem conta, sem nome e sem foto. A auditoria fica privada enquanto o grupo caminha e só entra no painel quando o grupo conclui, porque uma lista pública de ruas escuras e vazias ajudaria justamente quem a auditoria quer evitar ([decisions.md](decisions.md), 18/12/2026). Pelo mesmo motivo, quem visita o painel vê só o dia da caminhada, sem a hora, e o lugar aproximado.

**Como o projeto pode crescer.** Vejo quatro passos, e o app já dá conta dos três primeiros sem mudar nada:

- *Mais ruas no mesmo bairro.* Qualquer pessoa abre o site e começa uma auditoria, sem conta e sem instalar nada. Quando alguém digita uma rua que já tem auditoria publicada, o formulário oferece comparar com ela, então as caminhadas de grupos diferentes na mesma rua se somam em vez de começar do zero. Problemas achados por mais de uma auditoria ganham a etiqueta "confirmado".
- *Mais bairros no Rio.* A sugestão de ruas cobre a cidade inteira, e cada pedido já sai com o órgão certo. Uma associação de moradores ou uma escola pode fazer as próprias caminhadas e compartilhar só o link.
- *A própria prefeitura.* Toda segunda, o servidor manda um e-mail com o que continua aberto, por órgão e por bairro, com há quantos dias cada problema está aberto. Acho que uma linha como "Rioluz: 12 lâmpadas apagadas na Tijuca, a mais antiga aberta há 39 dias" (um exemplo inventado) é mais difícil de deixar de lado do que quarenta chamados soltos. Durante a avaliação, esse e-mail vai só para um endereço de teste meu. Os pontos publicados também saem em Open311 GeoReport v2, um padrão aberto para pedidos de serviço urbano que não são emergência (B5). Um sistema da prefeitura que leia esse padrão recebe os pontos sem ninguém construir uma integração. A localização sai arredondada em cerca de 100 m, e as descrições ficam de fora.
- *Outras cidades e instituições.* Outra cidade edita um único arquivo, [config/checklist.php](../config/checklist.php), com as próprias categorias, perguntas e órgãos, e aponta a busca de ruas para a sua área no `.env`. O código é aberto e roda no plano de hospedagem compartilhada mais barato, então um coletivo ou um projeto de extensão universitária consegue hospedar a sua cópia.

**Como verificar o impacto.** Estes são os números que um grupo acompanharia depois do evento, e o app já produz a maior parte deles:

- o estado de cada item e o número de marcações no mesmo trecho antes e depois da reauditoria (aparece no relatório);
- quantos problemas da primeira auditoria foram marcados de novo e quantos não foram encontrados;
- há quantos dias cada problema está aberto no painel do bairro e no relatório da semana;
- quantos pedidos foram gerados e, quando o grupo informar, quantos tiveram resposta da prefeitura.

Durante o hackathon, testei o app de três formas: numa rua de verdade, com dados inventados e em rodadas de usabilidade simuladas. Ainda não tenho números de impacto para mostrar.

## 3. Como o seu projeto funciona?

**Percurso principal.**

1. **Criar a auditoria.** O endereço do trecho (o número digitado vai junto com a rua sugerida), o bairro, o dia e a hora, e se é uma caminhada em grupo ou o seu próprio trajeto. Sem conta e sem nomes. O navegador guarda o acesso, e o grupo recebe um link secreto para marcar junto. Se alguém já publicou uma auditoria daquela rua, o formulário oferece comparar a nova caminhada com ela.
2. **Caminhar e marcar.** O formulário pergunta uma coisa por tela (o problema, a gravidade, onde fica e uma descrição), porque é usado no celular, à noite, andando. Cada marcação tem uma das oito categorias do checklist, escritas como problema ("Pouca luz ou pouca visibilidade", "Pouco movimento de pessoas", "Difícil pedir ajuda", "Sem placa ou orientação", "Ponto ou estação com medo de esperar", "Calçada ruim ou sem acessibilidade", "Assédio ou intimidação", "Lugar abandonado ou sujo"), uma gravidade de 1 ("Incomoda") a 3 ("Evito passar"), a localização do celular ou uma referência escrita ("em frente ao nº 120"), e uma descrição opcional. Escrevi as perguntas do checklist a partir dos critérios da auditoria em B3.
3. **Concluir.** Antes de fechar, o grupo responde uma pergunta para cada item que ninguém marcou, com três respostas escritas para aquele item (para o movimento de pessoas: "Movimentado", "Pouca gente" ou "Vazio"), ou "Não sei dizer". Sem isso, um item sem marcação pareceria perfeito, quando a rua pode estar só vazia e assustadora. Cada item recebe então um estado. Um item marcado fica "Crítico" quando alguma marcação é "Evito passar" e "Atenção" nos outros casos. Um item sem marcação segue a resposta: "Crítico" para a pior, "Atenção" para a do meio, "Bom" para a boa e "Não avaliado" para "Não sei dizer". Não há nota geral, porque problemas de tipos diferentes não se compensam.
4. **Pedidos e relatório da semana.** O relatório agrupa os pontos pelo órgão responsável e escreve um pedido para cada um, com mapa e versão para imprimir. No fim, uma caixa opcional copia os pedidos e abre o 1746. Ao tocar em "Concluir e mandar", a auditoria entra no painel público do bairro (`/painel`) e no relatório que o servidor manda à prefeitura toda segunda às 9h (`/relatorios` mostra cada semana enviada).
5. **Reauditoria.** "Refazer esta auditoria" começa uma nova caminhada no mesmo trecho. O novo relatório compara as duas: um ponto conta como visto de novo quando é da mesma categoria e está a até 30 m, ou tem a mesma referência.

**Tecnologias e por quê.** PHP 8.4 com Laravel 13, páginas Blade geradas no servidor e MySQL. Sou desenvolvedor Java e Spring e comecei por lá, mas o meu plano na HostGator é de hospedagem compartilhada, sem Java, e o regulamento exige a HostGator. Então, em 18/12, passei para Laravel, que roda nesse plano e mantém a mesma estrutura: controllers, validação, migrations e testes ([decisions.md](decisions.md), 18/12/2026). O mapa usa Leaflet e os mapas do OpenStreetMap, seguindo a política de uso deles (B7). A sugestão de ruas vem do Photon, um buscador de dados do OpenStreetMap, consultado pelo próprio servidor do app, para que o IP de quem visita não vá para terceiros (B8). O GitHub Actions roda 179 testes em SQLite e em MySQL e, quando passam na main, faz o deploy na HostGator por SSH.

Para testar se as pessoas entendiam o app, simulei com IA 8 rodadas de teste de usabilidade com personas fictícias, de 15 a 80 anos, com profissões e motivações diferentes (a última com 20 personas). Elas usaram uma cópia local do app, e cada rodada virou correções registradas no [decisions.md](decisions.md). Isso não substitui um teste com pessoas reais, que fica como próximo passo.

**Dados.** O app não usa fonte de dados externa. Tudo vem do que o grupo registra na caminhada. Nenhum dado pessoal é guardado: sem conta, nome, foto, rota ou IP. O texto livre recusa o que parece CPF, telefone, e-mail, placa, perfil de rede social, nome de pessoa ou ofensa, e a descrição recusa horários, que mostram a rotina de quem passa ali. O exemplo que quem avalia vê ("Exemplo", no topo) é uma rua inventada, criada por `php artisan demo:load`, sem coordenadas e com uma faixa em toda página avisando que é fictício. Os prints também usam dados inventados.

**Contra o mau uso.** Sem conta, alguém poderia encher o app de relatos falsos. Para dificultar, cada auditoria só pode ser editada com o seu link secreto (uma chave com hash num cookie), cada visitante tem limite de uso pelo hash do IP, os formulários têm um campo escondido que só robôs preenchem, e há limites de plausibilidade: no máximo 100 marcações, data da caminhada nos últimos 30 dias e pontos a até 2 km um do outro. A etiqueta "confirmado" também dá mais peso a problemas vistos por mais de uma auditoria.

**O que já funciona e o que ainda não.** Todo o percurso acima funciona e está coberto por testes. As limitações que conheço:

- o app não abre chamados no 1746 sozinho (precisa de login gov.br), e durante a avaliação o e-mail da semana vai para um endereço de teste, não para a prefeitura;
- a regra dos estados é minha e não foi validada com grupos reais;
- o órgão do pedido sai da categoria escolhida, não do texto;
- se dois grupos auditarem o mesmo trecho ao mesmo tempo, o painel mostra só a mais recente;
- a reauditoria não diz que um problema foi consertado, só que não foi marcado de novo;
- os órgãos do checklist são os do Rio;
- a localização precisa de HTTPS.

## 4. Faça o pitch do seu projeto

**Vídeo (até 1min30):** https://youtu.be/HI_fJta46dA

## Bibliografia

### B1 — Segurança das Mulheres: Percepção da Sociedade Brasileira sobre Violência

- **Autor ou instituição:** Instituto Patrícia Galvão e Instituto Locomotiva (com apoio da Uber), noticiado pelo Brasil de Fato, que republicou a Agência Brasil
- **Publicação:** 16/09/2026 (apresentada no 20º Encontro do Fórum Brasileiro de Segurança Pública). Campo de 22 a 30 de abril de 2026, 1.500 pessoas de 16 anos ou mais, online, margem de erro de 2,8 pontos.
- **Link ou identificação da fonte:** https://www.brasildefato.com.br/2026/09/16/violencia-muda-rotina-e-escolhas-de-98-das-mulheres-brasileiras/
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** 83% das mulheres evitam sair à noite, 69% mudam o caminho de sempre, 42% não se sentem nada seguras em pontos de ônibus e estações.
- **Onde foi utilizada:** Pergunta 1 e a seção "Sobre o projeto" do README.

### B2 — Reducing Crime Through Environmental Design: Evidence from a Randomized Experiment of Street Lighting in New York City

- **Autor ou instituição:** Aaron Chalfin, Benjamin Hansen, Jason Lerner e Lucie Parker. National Bureau of Economic Research, Working Paper 25798.
- **Publicação:** 2019
- **Link ou identificação da fonte:** https://www.nber.org/papers/w25798 (resumo: https://www.nber.org/digest/jul19/bright-lights-fewer-serious-crimes-new-york-city-projects)
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** depois de reforçar a iluminação em conjuntos habitacionais sorteados, os crimes graves noturnos em áreas externas caíram; a estimativa conservadora, contando as áreas vizinhas, é de pelo menos 36%.
- **Onde foi utilizada:** Pergunta 1, como evidência de que consertar a rua pode importar além da sensação de segurança.

### B3 — Women's Safety Audits: What Works and Where?

- **Autor ou instituição:** Melanie Lambrick e Kathryn Travers, Women in Cities International, para o Programa Cidades Mais Seguras da ONU-Habitat
- **Publicação:** 2008
- **Link ou identificação da fonte:** https://unhabitat.org/knowledge/publications/womens-safety-audit-what-works-and-where (PDF: https://peacewomen.org/sites/default/files/wps_womensafetyaudits_unhabitat_0.pdf)
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** a auditoria foi criada pelo METRAC em Toronto, em 1989; como funciona (um grupo caminha por um trecho e anota o que dá medo); os fatores observados, como iluminação, sinalização e desenho dos caminhos; e os tipos de mudança que cidades fizeram depois das auditorias.
- **Onde foi utilizada:** Perguntas 1 e 3, o checklist em `config/checklist.php` e o README.

### B4 — How to make a city safer for women and girls

- **Autor ou instituição:** ONU Mulheres
- **Publicação:** 10/07/2026
- **Link ou identificação da fonte:** https://www.unwomen.org/en/articles/explainer/how-to-make-a-city-safer-for-women-and-girls
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** a iniciativa Safe Cities and Safe Public Spaces (desde 2011) usa "caminhadas exploratórias de mulheres" para achar onde elas se sentem inseguras.
- **Onde foi utilizada:** Pergunta 1.

### B5 — GeoReport v2

- **Autor ou instituição:** Open311
- **Link ou identificação da fonte:** https://wiki.open311.org/GeoReport_v2/
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** o padrão para pedidos de serviço urbano com localização que não são emergência: os endpoints `services` e `requests` e os status `open` e `closed`.
- **Onde foi utilizada:** Pergunta 2 (escalabilidade) e o feed Open311 do app.

### B6 — Reparo de luminária (Central 1746)

- **Autor ou instituição:** Prefeitura do Rio de Janeiro, portal de serviços carioca.rio
- **Link ou identificação da fonte:** https://carioca.rio/servicos/reparo-de-lampada-apagada/
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** a Central 1746 do Rio recebe pedidos específicos para problemas da cidade, como o reparo de uma lâmpada apagada.
- **Onde foi utilizada:** Pergunta 2 e os órgãos em `config/checklist.php`.

### B7 — Tile Usage Policy

- **Autor ou instituição:** OpenStreetMap Foundation
- **Link ou identificação da fonte:** https://operations.osmfoundation.org/policies/tiles/
- **Data de acesso:** 19/12/2026
- **Informação utilizada:** sites precisam mandar um Referer válido e mostrar o crédito "© OpenStreetMap contributors" no mapa.
- **Onde foi utilizada:** Pergunta 3 e o mapa do relatório (veja [decisions.md](decisions.md), 19/12/2026).

### B8 — Photon API e a licença do OpenStreetMap

- **Autor ou instituição:** komoot (Photon) e OpenStreetMap Foundation (licença dos dados)
- **Link ou identificação da fonte:** https://github.com/komoot/photon/blob/master/docs/api-v1.md e https://www.openstreetmap.org/copyright
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** os parâmetros de busca (`bbox`, `layer=street`, `limit`), que o servidor público photon.komoot.io serve para buscas ocasionais, e que os dados do OpenStreetMap estão sob a ODbL e exigem o crédito "© OpenStreetMap contributors".
- **Onde foi utilizada:** Pergunta 3 e a sugestão de ruas no formulário de nova auditoria (veja [decisions.md](decisions.md), 20/12/2026).

### B9 — Denunciar e buscar ajuda a vítimas de violência contra mulheres (Ligue 180)

- **Autor ou instituição:** Ministério das Mulheres, Governo Federal (gov.br)
- **Link ou identificação da fonte:** https://www.gov.br/pt-br/servicos/denunciar-e-buscar-ajuda-a-vitimas-de-violencia-contra-mulheres
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** o Ligue 180 é a central nacional para mulheres em situação de violência e para quem quer denunciar, gratuita e aberta 24 horas.
- **Onde foi utilizada:** o quadro "Presenciou ou sofreu um crime?" nas telas de marcação e de relatório (veja [decisions.md](decisions.md), 20/12/2026).

### B10 — Fazer denúncia: Disque Denúncia

- **Autor ou instituição:** Governo do Estado do Rio de Janeiro, página de serviço no gov.br
- **Link ou identificação da fonte:** https://www.gov.br/en/state-services/servico_estadual?id=17313
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** o Disque Denúncia recebe denúncias anônimas no estado do Rio pelo (21) 2253-1177.
- **Onde foi utilizada:** o mesmo quadro.

### B11 — Aplicativo 190RJ

- **Autor ou instituição:** Governo do Estado do Rio de Janeiro, página de serviço no gov.br
- **Link ou identificação da fonte:** https://www.gov.br/en/state-services/servico_estadual?id=16412
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** o 190 é o número para pedir ajuda à Polícia Militar do Rio de Janeiro.
- **Onde foi utilizada:** o mesmo quadro.
