/* Public landing-page snapshot, 2026-11-05. No private account data. */
window.UIM_CONTENT = {
  council: { shortName: 'CHS SC · UIM', title: 'Unified Internal Mechanism', tagline: 'Ne Quis Post Tergum', email: 'conahssc.nasugbu@g.batstate-u.edu.ph', address: 'BatStateU, Nasugbu' },
  people: [
    ['balboa','Mr. Marwin Paul B. Balboa','Adviser','leadership','balboa'],
    ['pepino','Pepino, Carl Steven, Tengco','President','leadership','pepino'],
    ['villacrusis','Villacrusis, JC Zylene, Castillo','VP Internal Affairs','leadership','villacrusis'],
    ['falces','Falces, Robbie Andrei, Del Valle','VP External Affairs','leadership','falces'],
    ['panganiban','Panganiban, Reychelle Claire, Sobrevilla','CFIM Head','cfim','panganiban-head'],
    ['de-ocampo','De Ocampo, Alliah Jeanne, Espiritu','Finance Officer','cfim','de-ocampo'],
    ['sanchez','Sanchez, Riane Myles, Vivas','Deputy Finance Officer','cfim','sanchez'],
    ['binauhan','Binauhan, Lhenjamin, Pangindian','Auditor','cfim','binauhan'],
    ['tabiolo','Tabiolo, Jean Clouie, Mendoza','CFIM Member','cfim','tabiolo'],
    ['macalalad','Macalalad, Sairylle, Pedraza','CFIM Member','cfim','macalalad'],
    ['banaag','Banaag, Precious, Macalindong','CFIM Member','cfim','banaag'],
    ['caponpon','Caponpon, Janher, Bartolome','CHEAR Head','chear','caponpon-head'],
    ['bachillar','Bachillar, Carl David, Magsino','CHEAR Member','chear','bachillar'],
    ['panaligan','Panaligan, Alliyah Carla, Busalla','CHEAR Member','chear','panaligan'],
    ['ellao','Ellao, Florencio Cyner, Macalindong','CHEAR Member','chear','ellao'],
    ['grino','Griño, Alliah Mie, Abiado','CADS Head','cads','grino-head'],
    ['balondo','Balondo, Lance Josef, Carumba','Secretary General / Facilitating Officer','cads','balondo'],
    ['emam','Emam, Rania, Maruhom','Deputy Secretary','cads','emam'],
    ['dabu','Dabu, Latria-Nicole, Landicho','CADS Member','cads','dabu'],
    ['pantoja','Pantoja, Rhain Huone, Diaz','CADS Member','cads','pantoja'],
    ['mendoza','Mendoza, Krizel Ann, Miranda','CADS Member','cads','mendoza-cads']
  ].map(([id,name,role,group,file]) => ({id,name,role,group,photo:'public/assets/people/'+file+'.webp'})),
  committees: [
    {id:'cfim',abbr:'CFIM',name:'Committee on Financial Integrity and Management',blurb:'Fund requests and financial support documents.',request:'Fund requests',head:'panganiban',members:['de-ocampo','sanchez','binauhan','tabiolo','macalalad','banaag'],logo:'cfim.webp'},
    {id:'chear',abbr:'CHEAR',name:'Committee on Honing and Enhancing Artistry and Representation',blurb:'Assistance requests.',request:'Assistance',head:'caponpon',members:['villacrusis','bachillar','panaligan','ellao'],logo:'chear.webp'},
    {id:'cads',abbr:'CADS',name:'Committee on Academic Documents and Support',blurb:'Document tracking.',request:'Document tracking',head:'grino',members:['balondo','emam','dabu','pantoja','mendoza'],logo:'cads.webp'}
  ],
  directory: ['CAMS','CARESS','CAST','CCAPE','CDRRM','CORE','CSDG'].map(abbr=>({abbr,logo:abbr.toLowerCase()+'.jpeg'})),
  slides: [
    {title:'The people behind the council.',label:'Adviser & higher executives',ids:['balboa','pepino','villacrusis'],feature:'pepino',caption:'Pepino, Carl Steven, Tengco · President'},
    {title:'Financial integrity. Real people.',label:'CFIM · Financial integrity & management',ids:['de-ocampo','panganiban','sanchez'],feature:'panganiban',caption:'Panganiban, Reychelle Claire, Sobrevilla · CFIM Head'},
    {title:'A place for artistry & representation.',label:'CHEAR · Artistry & representation',ids:['panaligan','caponpon','bachillar'],feature:'caponpon',caption:'Caponpon, Janher, Bartolome · CHEAR Head'},
    {title:'Academic support, with a human face.',label:'CADS · Academic documents & support',ids:['emam','grino','balondo'],feature:'grino',caption:'Griño, Alliah Mie, Abiado · CADS Head'}
  ]
};
