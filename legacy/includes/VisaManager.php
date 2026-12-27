<?php
// This file manages visa data as JSON
// Used by both admin interface and customer-facing visa guide

class VisaManager {
  private $jsonFile;
  
  public function __construct(){
    // Data file in customer folder for shared access
    $this->jsonFile = __DIR__ . '/../customer/visas_data.json';
    if(!file_exists($this->jsonFile)){
      $this->initializeData();
    }
  }
  
  private function initializeData(){
    // Initialize with existing visa data
    $data = [
      'visas' => [],
      'updated_at' => date('Y-m-d H:i:s'),
      'version' => 1
    ];
    file_put_contents($this->jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
  }
  
  public function getAll(){
    $data = json_decode(file_get_contents($this->jsonFile), true);
    return $data['visas'] ?? [];
  }
  
  public function getByGroup($group){
    $visas = $this->getAll();
    return array_filter($visas, function($v) use ($group){
      return $v['g'] === $group;
    });
  }
  
  public function getById($id){
    $visas = $this->getAll();
    foreach($visas as $visa){
      if($visa['id'] === $id) return $visa;
    }
    return null;
  }
  
  public function add($visa){
    $data = json_decode(file_get_contents($this->jsonFile), true);
    $visa['created_at'] = date('Y-m-d H:i:s');
    $data['visas'][] = $visa;
    $data['updated_at'] = date('Y-m-d H:i:s');
    return $this->save($data);
  }
  
  public function update($id, $updates){
    $data = json_decode(file_get_contents($this->jsonFile), true);
    foreach($data['visas'] as &$visa){
      if($visa['id'] === $id){
        $visa = array_merge($visa, $updates);
        $visa['updated_at'] = date('Y-m-d H:i:s');
        break;
      }
    }
    $data['updated_at'] = date('Y-m-d H:i:s');
    return $this->save($data);
  }
  
  public function delete($id){
    $data = json_decode(file_get_contents($this->jsonFile), true);
    $data['visas'] = array_filter($data['visas'], function($v) use ($id){
      return $v['id'] !== $id;
    });
    $data['visas'] = array_values($data['visas']);
    $data['updated_at'] = date('Y-m-d H:i:s');
    return $this->save($data);
  }
  
  private function save($data){
    return file_put_contents($this->jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
  }
  
  public function exportForVisaGuide(){
    // Format data for use in visa_guide.html
    $visas = $this->getAll();
    return json_encode($visas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
  }
}

// Create instance if needed
$vm = new VisaManager();
?>
